<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Odp;
use App\Services\OdpGroupService;
use App\Services\SnapshotService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TrashController extends Controller
{
    public function index()
    {
        $odps = Odp::onlyTrashed()
            ->withCount(['customers as carried_count' => fn ($q) => $q->withTrashed()->whereColumn('customers.deleted_at', 'odps.deleted_at')])
            ->orderByDesc('deleted_at')->get();
        $customers = Customer::onlyTrashed()->whereHas('odp')->with('odp')->orderByDesc('deleted_at')->get();

        return view('trash', compact('odps', 'customers'));
    }

    public function restore(string $type, int $id)
    {
        Gate::authorize($type === 'odp' ? 'odp' : 'cust');

        SnapshotService::wrap(function () use ($type, $id) {
            if ($type === 'odp') {
                $odp = Odp::onlyTrashed()->lockForUpdate()->findOrFail($id);
                $ts = $odp->getRawOriginal('deleted_at');
                $odp->urutan = (int) Odp::inGroup($odp->area, $odp->pon, (int) $odp->lantai)->max('urutan') + 1;
                $odp->restore();
                Customer::onlyTrashed()->where('odp_id', $odp->id)->where('deleted_at', $ts)->restore();
                OdpGroupService::renumber($odp->area, $odp->pon, (int) $odp->lantai);
                ActivityLog::record('RESTORE', $odp->fresh()->nama, 'ODP dipulihkan bersama pelanggannya');

                return;
            }

            $c = Customer::onlyTrashed()->findOrFail($id);
            $odp = Odp::lockForUpdate()->find($c->odp_id);
            if (! $odp) {
                throw ValidationException::withMessages(['restore' => 'ODP pelanggan ini masih di recycle bin. Pulihkan ODP terlebih dahulu.']);
            }
            if ($c->port_num > $odp->capacity) {
                throw ValidationException::withMessages(['restore' => "Port {$c->port_num} melebihi kapasitas ODP saat ini."]);
            }
            if (Customer::where('odp_id', $odp->id)->where('port_num', $c->port_num)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['restore' => "Port {$c->port_num} pada {$odp->nama} sudah terisi."]);
            }
            if (config('odp.unique_customer') && Customer::where('customer_code', $c->customer_code)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['restore' => "Kode pelanggan {$c->customer_code} sudah dipakai di port lain."]);
            }
            $c->restore();
            ActivityLog::record('RESTORE', $c->name, "Dipulihkan ke {$odp->nama} port {$c->port_num}");
        });

        return back()->with('ok', 'Item dipulihkan.');
    }

    public function destroy(string $type, int $id)
    {
        DB::transaction(function () use ($type, $id) {
            if ($type === 'odp') {
                $o = Odp::onlyTrashed()->findOrFail($id);
                Customer::withTrashed()->where('odp_id', $id)->forceDelete();
                $o->forceDelete();
                ActivityLog::record('DELETE_ODP', $o->nama, 'Dihapus permanen');
            } else {
                $c = Customer::onlyTrashed()->findOrFail($id);
                $c->forceDelete();
                ActivityLog::record('DELETE_CUSTOMER', $c->name, 'Dihapus permanen');
            }
        });

        return back()->with('ok', 'Item dihapus permanen.');
    }

    public function empty()
    {
        DB::transaction(function () {
            $n = Odp::onlyTrashed()->count() + Customer::onlyTrashed()->count();
            Customer::onlyTrashed()->forceDelete();
            Odp::onlyTrashed()->forceDelete();
            ActivityLog::record('DELETE_ODP', 'Recycle Bin', "Dikosongkan ({$n} item)");
        });

        return back()->with('ok', 'Recycle bin dikosongkan.');
    }
}
