<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use Illuminate\Http\Request;

class TopologyController extends Controller
{
    public function __invoke(Request $r)
    {
        $odps = Odp::filter($r)->with('customers:id,odp_id,port_num')
            ->orderBy('area')->orderBy('pon')->orderBy('lantai')->orderBy('urutan')->get();

        // Area -> PON -> Lantai -> ODP
        $tree = $odps->groupBy(fn ($o) => $o->area ?: 'Tanpa area')
            ->map(fn ($g) => $g->groupBy('pon')->map(fn ($p) => $p->groupBy('lantai')));

        return view('topology', compact('tree'));
    }
}