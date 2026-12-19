<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Services\OdpGroupService;
use App\Services\SnapshotService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OdpController extends Controller
{
    private function rules(): array
    {
        return [
            'pon' => 'required|string|max:50',
            'lantai' => 'required|integer|min:0|max:200',
            'nomor_odp' => 'required|integer|min:1|max:100000',
            'nama' => 'nullable|string|max:150',
            'area' => ['required', Rule::in(Area::names())],
            'lokasi' => 'nullable|string|max:150',
            'status' => ['required', Rule::in(Odp::STATUSES)],
            'splitter1_ratio' => ['required', Rule::in(Odp::RATIOS)],
            'splitter2_ratio' => ['required', Rule::in([...Odp::RATIOS, 'NONE'])],
        ];
    }

    private function data(Request $r): array
    {
        $d = $r->validate($this->rules());
        $d['lokasi'] = $d['lokasi'] ?? '';
        $d['nama'] = trim((string) ($d['nama'] ?? '')) ?: ($d['pon'] . ' ODP ' . $d['nomor_odp']);
        return $d;
    }

    private function dupError(): ValidationException
    {
        return ValidationException::withMessages(['nomor_odp' => 'Nomor ODP sudah digunakan pada area, PON, dan lantai tersebut.']);
    }

    private function groupLabel(Odp $o): string
    {
        return ($o->area ?: 'Tanpa area') . " / {$o->pon} / Lantai {$o->lantai}";
    }

    public function index(Request $r)
    {
        $with = ['customers:id,odp_id,port_num,name,customer_code,service_number'];
        $odps = Odp::filter($r)->withCount('customers')->with($with)
            ->orderBy('area')->orderBy('pon')->orderBy('lantai')->orderBy('urutan')
            ->paginate(100)->withQueryString();

        $groupMax = Odp::selectRaw('area, pon, lantai, MAX(nomor_odp) as m')->groupBy('area', 'pon', 'lantai')->get()
            ->mapWithKeys(fn ($g) => [($g->area ?? '') . '|' . $g->pon . '|' . $g->lantai => (int) $g->m])->all();

        // Detail untuk modal; ODP dari ?open=ID ikut disertakan walau di luar halaman/filter ini
        $list = $odps->getCollection();
        if ($r->filled('open') && !$list->contains('id', (int) $r->input('open'))) {
            $extra = Odp::withCount('customers')->with($with)->find((int) $r->input('open'));
            if ($extra) $list = $list->concat([$extra]);
        }
        $detail = $list->mapWithKeys(fn ($o) => [$o->id => $this->detailOf($o)])->all();

        $areaList = auth()->user()->can('super') ? Area::orderBy('name')->get() : collect();
        $areaUse = $areaList->isEmpty() ? [] : Odp::withTrashed()->selectRaw('area, COUNT(*) as c')
            ->whereNotNull('area')->groupBy('area')->pluck('c', 'area')->all();

        return view('odp.index', compact('odps', 'groupMax', 'detail', 'areaList', 'areaUse'));
    }

    private function detailOf(Odp $o): array
    {
        return [
            'id' => $o->id, 'nama' => $o->nama, 'pon' => $o->pon, 'lantai' => $o->lantai,
            'area' => $o->area, 'lokasi' => $o->lokasi, 'status' => $o->status, 'badge' => $o->badge(),
            's1' => $o->splitter1_ratio, 's2' => $o->splitter2_ratio,
            'capacity' => $o->capacity, 'used' => $o->used, 'free' => $o->free, 'percent' => $o->percent,
            'ports' => $o->customers->mapWithKeys(fn ($c) => [$c->port_num => [
                'name' => $c->name, 'code' => $c->customer_code, 'svc' => $c->service_number,
            ]])->all(),
            'customers' => $o->customers->sortBy('port_num')->values()->map(fn ($c) => [
                'id' => $c->id, 'port' => $c->port_num, 'code' => $c->customer_code,
                'name' => $c->name, 'svc' => $c->service_number,
                'destroy_url' => route('customers.destroy', $c),
            ])->all(),
            'show_url' => route('odp.show', $o),
            'add_url' => route('customers.index', ['odp' => $o->id]),
        ];
    }

    public function show(Odp $odp)
    {
        $odp->loadCount('customers');
        $ports = $odp->customers()->get()->keyBy('port_num');
        return view('odp.show', compact('odp', 'ports'));
    }

    public function store(Request $r)
    {
        $d = $this->data($r);
        SnapshotService::wrap(function () use ($d) {
            $dup = Odp::inGroup($d['area'], $d['pon'], (int) $d['lantai'])
                ->where('nomor_odp', $d['nomor_odp'])->lockForUpdate()->exists();
            if ($dup) throw $this->dupError();

            $odp = Odp::create($d + ['urutan' => $d['nomor_odp']]);
            OdpGroupService::renumber($odp->area, $odp->pon, (int) $odp->lantai);
            ActivityLog::record('CREATE_ODP', $odp->nama, 'Menambah ODP di ' . $this->groupLabel($odp));
        });
        return redirect()->route('odp.index')->with('ok', 'ODP ditambahkan.');
    }

    public function update(Request $r, Odp $odp)
    {
        $d = $this->data($r);
        SnapshotService::wrap(function () use ($d, $odp) {
            $o = Odp::lockForUpdate()->findOrFail($odp->id);

            $dup = Odp::inGroup($d['area'], $d['pon'], (int) $d['lantai'])
                ->where('nomor_odp', $d['nomor_odp'])->where('id', '!=', $o->id)->lockForUpdate()->exists();
            if ($dup) throw $this->dupError();

            // Kapasitas baru tidak boleh lebih kecil dari port terpakai tertinggi
            $cap = Odp::ratioNum($d['splitter1_ratio']) + Odp::ratioNum($d['splitter2_ratio']);
            $max = (int) $o->customers()->max('port_num');
            if ($max > $cap) {
                throw ValidationException::withMessages([
                    'splitter1_ratio' => "Kapasitas baru ({$cap} port) lebih kecil dari port terpakai tertinggi (port {$max}).",
                ]);
            }

            $oldArea = $o->area;
            $oldPon = $o->pon;
            $oldLantai = (int) $o->lantai;
            $regroup = ($oldArea ?? '') !== $d['area'] || $oldPon !== $d['pon'] || $oldLantai !== (int) $d['lantai'];
            $urutan = ($regroup || (int) $o->nomor_odp !== (int) $d['nomor_odp']) ? $d['nomor_odp'] : $o->urutan;

            $o->update($d + ['urutan' => $urutan]);
            OdpGroupService::renumber($o->area, $o->pon, (int) $o->lantai);
            if ($regroup) OdpGroupService::renumber($oldArea, $oldPon, $oldLantai);

            ActivityLog::record('UPDATE_ODP', $o->nama, 'Mengubah data ODP');
        });
        return redirect()->back()->with('ok', 'ODP diperbarui.');
    }

    public function destroy(Odp $odp)
    {
        SnapshotService::wrap(function () use ($odp) {
            $o = Odp::lockForUpdate()->findOrFail($odp->id);
            $ts = now()->format('Y-m-d H:i:s');
            $n = $o->customers()->count();
            Customer::where('odp_id', $o->id)->update(['deleted_at' => $ts]);
            Odp::whereKey($o->id)->update(['deleted_at' => $ts]);
            OdpGroupService::renumber($o->area, $o->pon, (int) $o->lantai);
            ActivityLog::record('DELETE_ODP', $o->nama, "Dipindah ke recycle bin bersama {$n} pelanggan");
        });
        return redirect()->route('odp.index')->with('ok', 'ODP dipindahkan ke recycle bin.');
    }

    /** Drag & drop: ids = urutan baru (satu grup). Mendukung subset akibat filter. */
    public function reorder(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array|min:2', 'ids.*' => 'integer'])['ids'];

        SnapshotService::wrap(function () use ($ids) {
            $odps = Odp::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $groups = $odps->map(fn ($o) => ($o->area ?? '') . '|' . $o->pon . '|' . $o->lantai)->unique();
            if ($odps->count() !== count($ids) || $groups->count() !== 1) {
                throw ValidationException::withMessages(['ids' => 'Urut ulang hanya boleh pada grup area, PON, dan lantai yang sama.']);
            }
            $slots = $odps->pluck('urutan')->sort()->values();
            foreach ($ids as $i => $id) {
                $odps[$id]->update(['urutan' => $slots[$i]]);
            }
            $f = $odps->first();
            OdpGroupService::renumber($f->area, $f->pon, (int) $f->lantai);
            ActivityLog::record('DRAG_DROP', $this->groupLabel($f), 'Mengurutkan ulang ODP dengan drag & drop');
        });
        return response()->json(['ok' => true]);
    }

    /** Tombol naik/turun. */
    public function move(Request $r, Odp $odp)
    {
        $dir = $r->validate(['direction' => 'required|in:up,down'])['direction'];

        SnapshotService::wrap(function () use ($odp, $dir) {
            $list = Odp::inGroup($odp->area, $odp->pon, (int) $odp->lantai)
                ->orderBy('urutan')->orderBy('id')->lockForUpdate()->get()->values();
            $i = $list->search(fn ($o) => $o->id === $odp->id);
            $j = $dir === 'up' ? $i - 1 : $i + 1;
            if ($i === false || !isset($list[$j])) return;

            [$a, $b] = [$list[$i]->urutan, $list[$j]->urutan];
            $list[$i]->update(['urutan' => $b]);
            $list[$j]->update(['urutan' => $a]);
            OdpGroupService::renumber($odp->area, $odp->pon, (int) $odp->lantai);
            ActivityLog::record('REORDER', $this->groupLabel($odp), 'Memindah ODP ' . ($dir === 'up' ? 'naik' : 'turun'));
        });
        return back()->with('ok', 'Urutan diperbarui.');
    }
}