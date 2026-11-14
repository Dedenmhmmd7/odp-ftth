<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $odps = Odp::filter($r)->withCount('customers')
            ->orderBy('pon')->orderBy('lantai')->orderBy('urutan')->get();

        $used = $odps->sum('customers_count');
        $kpi = [
            'PON' => $odps->pluck('pon')->unique()->count(),
            'Lantai' => $odps->map(fn ($o) => $o->pon.'|'.$o->lantai)->unique()->count(),
            'ODP' => $odps->count(),
            'Port Terpakai' => $used,
            'Port Tersedia' => max(0, $odps->sum(fn ($o) => $o->capacity) - $used),
            'Pelanggan' => $used,
        ];

        return view('dashboard', ['odps' => $odps->take(24), 'kpi' => $kpi, 'total' => $odps->count()]);
    }
}
