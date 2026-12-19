<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Odp;
use App\Services\SnapshotService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    private function rules(): array
    {
        return [
            'odp_id' => ['required', Rule::exists('odps', 'id')->whereNull('deleted_at')],
            'port_num' => 'required|integer|min:1',
            'customer_code' => 'required|string|max:50',
            'name' => 'required|string|max:150',
            'service_number' => 'required|string|max:50',
            'remarks' => 'nullable|string|max:500',
        ];
    }

    private function check(array $d, ?int $ignore = null): Odp
    {
        $odp = Odp::lockForUpdate()->findOrFail($d['odp_id']);
        if ($d['port_num'] > $odp->capacity) {
            throw ValidationException::withMessages(['port_num' => "Port melebihi kapasitas ODP ({$odp->capacity} port)."]);
        }
        $taken = Customer::where('odp_id', $odp->id)->where('port_num', $d['port_num'])
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->lockForUpdate()->exists();
        if ($taken) {
            throw ValidationException::withMessages(['port_num' => "Port {$d['port_num']} sudah dipakai pelanggan lain."]);
        }

        if (config('odp.unique_customer')) {
            $dup = Customer::with('odp')->where('customer_code', $d['customer_code'])
                ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))
                ->lockForUpdate()->first();
            if ($dup) {
                throw ValidationException::withMessages([
                    'customer_code' => "Kode pelanggan ini sudah terhubung di {$dup->odp?->nama} port {$dup->port_num}.",
                ]);
            }
        }

        return $odp;
    }

    public function index(Request $r)
{
    $hasOdpFilter = $r->filled('pon') || $r->filled('lantai') || $r->filled('area');

    $customers = Customer::with('odp')
        ->when($hasOdpFilter, fn ($q) => $q->whereHas('odp', function ($o) use ($r) {
            $o->when($r->filled('pon'), fn ($o) => $o->where('pon', $r->input('pon')))
              ->when($r->filled('lantai'), fn ($o) => $o->where('lantai', (int) $r->input('lantai')))
              ->when($r->filled('area'), fn ($o) => $r->input('area') === '__none'
                  ? $o->whereNull('area')
                  : $o->where('area', $r->input('area')));
        }))
        ->when($r->filled('q'), function ($q) use ($r) {
            $like = Odp::like($r->input('q'));
            $q->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhere('customer_code', 'like', $like)
                ->orWhere('service_number', 'like', $like)
                ->orWhereHas('odp', fn ($o) => $o->where('nama', 'like', $like)->orWhere('area', 'like', $like)));
        })
        ->orderBy('name')->paginate(50)->withQueryString();

    $odpData = Odp::with('customers:id,odp_id,port_num')->orderBy('area')->orderBy('pon')->orderBy('lantai')->orderBy('urutan')->get()
        ->map(fn ($o) => [
            'id' => $o->id, 'nama' => $o->nama, 'area' => $o->area, 'capacity' => $o->capacity,
            'used' => $o->customers->pluck('id', 'port_num'),
        ])->values();

    return view('customers.index', compact('customers', 'odpData'));
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        SnapshotService::wrap(function () use ($d) {
            $odp = $this->check($d);
            $c = Customer::create($d);
            ActivityLog::record('ADD_CUSTOMER', $c->name, "Dihubungkan ke {$odp->nama} port {$c->port_num}");
        });

        return redirect()->route('customers.index')->with('ok', 'Pelanggan ditambahkan.');
    }

    public function update(Request $r, Customer $customer)
    {
        $d = $r->validate($this->rules());
        SnapshotService::wrap(function () use ($d, $customer) {
            $odp = $this->check($d, $customer->id);
            $customer->update($d);
            ActivityLog::record('UPDATE_CUSTOMER', $customer->name, "ODP {$odp->nama} port {$customer->port_num}");
        });

        return redirect()->back()->with('ok', 'Pelanggan diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        SnapshotService::wrap(function () use ($customer) {
            $customer->delete();
            ActivityLog::record('DELETE_CUSTOMER', $customer->name, 'Dipindah ke recycle bin');
        });

        return redirect()->back()->with('ok', 'Pelanggan dipindahkan ke recycle bin.');
    }
}
