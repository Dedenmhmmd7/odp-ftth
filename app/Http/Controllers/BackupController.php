<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use App\Services\BackupService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function json()
    {
        $name = 'odp-backup-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () {
            echo json_encode(BackupService::export(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }, $name, ['Content-Type' => 'application/json']);
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|max:20480']);
        try {
            $n = BackupService::import($r->file('file')->get());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('ok', "Impor berhasil: {$n} ODP.");
    }

    public function csv(Request $r): StreamedResponse
    {
        $q = Odp::filter($r)->with('customers:id,odp_id,port_num,name')
            ->orderBy('pon')->orderBy('lantai')->orderBy('urutan');

        $safe = function ($v) {
            $v = (string) $v;

            return ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'".$v : $v;
        };

        return response()->streamDownload(function () use ($q, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'PON', 'Lantai', 'No. ODP', 'Nama ODP', 'Lokasi', 'Status', 'Splitter 1', 'Splitter 2',
                'Kapasitas Port', 'Port Terpakai', 'Port Tersedia', 'Utilisasi (%)', 'Pelanggan Terhubung']);
            $no = 0;
            $cap = 0;
            $used = 0;
            foreach ($q->lazyById(500) as $o) {
                // lazyById mengurutkan by id; urutan tampilan sudah cukup untuk ekspor
                $no++;
                $cap += $o->capacity;
                $used += $o->used;
                fputcsv($out, [
                    $no, $safe($o->pon), $o->lantai, $o->nomor_odp, $safe($o->nama), $safe($o->lokasi), $o->status,
                    $o->splitter1_ratio, $o->splitter2_ratio, $o->capacity, $o->used, $o->free, $o->percent,
                    $safe($o->customers->sortBy('port_num')->map(fn ($c) => $c->name.' (P'.$c->port_num.')')->implode('; ')),
                ]);
            }
            fputcsv($out, ['TOTAL', '', '', '', '', '', '', '', '', $cap, $used, max(0, $cap - $used), $cap ? round($used / $cap * 100) : 0, '']);
            fclose($out);
        }, 'odp-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
