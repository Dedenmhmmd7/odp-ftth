<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use Illuminate\Http\Request;

class TopologyController extends Controller
{
    public function __invoke(Request $r)
    {
        $odps = Odp::filter($r)->with('customers:id,odp_id,port_num')
            ->orderBy('pon')->orderBy('lantai')->orderBy('urutan')->get();

        return view('topology', ['tree' => $odps->groupBy('pon')->map(fn ($g) => $g->groupBy('lantai'))]);
    }
}
