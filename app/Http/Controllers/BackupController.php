<?php

namespace App\Http\Controllers;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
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
        
    public function xlsx(Request $r)
{
    $q = Odp::filter($r)->with('customers:id,odp_id,port_num,name')
        ->orderBy('area')->orderBy('pon')->orderBy('lantai')->orderBy('urutan')->orderBy('id');

    $filters = [
        'Area: ' . ($r->filled('area') ? ($r->input('area') === '__none' ? 'Tanpa area' : $r->input('area')) : 'Semua'),
        'PON: ' . ($r->input('pon') ?: 'Semua'),
        'Lantai: ' . ($r->filled('lantai') ? $r->input('lantai') : 'Semua'),
    ];
    if ($r->filled('q')) $filters[] = 'Cari: ' . $r->input('q');

    $when = now()->timezone('Asia/Jakarta');
    $name = 'laporan-odp-' . $when->format('Ymd-Hi') . '.xlsx';
    $cols = 15;

    // Lebar kolom dan sel gabungan (judul, tanggal, filter)
    $options = new Options();
    foreach ([6, 18, 10, 8, 9, 24, 26, 14, 10, 10, 11, 11, 11, 12, 48] as $i => $w) {
        $options->setColumnWidth($w, $i + 1);
    }
    foreach ([1, 2, 3] as $rowNo) $options->mergeCells(0, $rowNo, $cols - 1, $rowNo);

    // Gaya
    $line = new Border(new BorderPart(Border::BOTTOM, 'E4E4E7', Border::WIDTH_THIN, Border::STYLE_SOLID));
    $st = function (array $o = []) use ($line) {
        $s = (new Style())->setFontSize($o['size'] ?? 10)->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
        if (!empty($o['bold'])) $s->setFontBold();
        if (isset($o['color'])) $s->setFontColor($o['color']);
        if (isset($o['bg'])) $s->setBackgroundColor($o['bg']);
        if (isset($o['align'])) $s->setCellAlignment($o['align']);
        if (!empty($o['wrap'])) $s->setShouldWrapText(true);
        if (!empty($o['border'])) $s->setBorder($line);
        if (isset($o['fmt'])) $s->setFormat($o['fmt']);
        return $s;
    };
    $C = CellAlignment::CENTER;

    $statusStyle = [
        'ACTIVE' => $st(['bold' => true, 'align' => $C, 'border' => true, 'color' => '047857', 'bg' => 'D1FAE5']),
        'MAINTENANCE' => $st(['bold' => true, 'align' => $C, 'border' => true, 'color' => 'B45309', 'bg' => 'FEF3C7']),
        'FAULT' => $st(['bold' => true, 'align' => $C, 'border' => true, 'color' => 'BE123C', 'bg' => 'FFE4E6']),
        'OFFLINE' => $st(['bold' => true, 'align' => $C, 'border' => true, 'color' => '52525B', 'bg' => 'F4F4F5']),
        'EMPTY' => $st(['bold' => true, 'align' => $C, 'border' => true, 'color' => '52525B', 'bg' => 'F4F4F5']),
    ];
    $pctStyle = [
        'ok' => $st(['align' => $C, 'border' => true, 'fmt' => '0%']),
        'warn' => $st(['bold' => true, 'align' => $C, 'border' => true, 'fmt' => '0%', 'color' => 'B45309', 'bg' => 'FEF3C7']),
        'bad' => $st(['bold' => true, 'align' => $C, 'border' => true, 'fmt' => '0%', 'color' => 'BE123C', 'bg' => 'FFE4E6']),
    ];
    $text = $st(['border' => true]);
    $textB = $st(['border' => true, 'bold' => true]);
    $center = $st(['border' => true, 'align' => $C]);
    $wrap = $st(['border' => true, 'wrap' => true, 'color' => '3F3F46']);

    // Baris ringkasan (subtotal / total)
    $summary = function (string $label, int $n, int $cap, int $used, string $bg, string $fg) use ($st, $C) {
        $s = $st(['bold' => true, 'bg' => $bg, 'color' => $fg]);
        $sc = $st(['bold' => true, 'bg' => $bg, 'color' => $fg, 'align' => $C]);
        $sp = $st(['bold' => true, 'bg' => $bg, 'color' => $fg, 'align' => $C, 'fmt' => '0%']);
        $cells = [];
        foreach (['', $label, '', '', '', $n . ' ODP', '', '', '', ''] as $v) $cells[] = Cell::fromValue($v, $s);
        $cells[] = Cell::fromValue($cap, $sc);
        $cells[] = Cell::fromValue($used, $sc);
        $cells[] = Cell::fromValue(max(0, $cap - $used), $sc);
        $cells[] = Cell::fromValue($cap ? $used / $cap : 0, $sp);
        $cells[] = Cell::fromValue('', $s);
        return new Row($cells);
    };

    $tmp = tempnam(sys_get_temp_dir(), 'odp');
    $writer = new Writer($options);
    $writer->openToFile($tmp);
    $writer->getCurrentSheet()->setName('Laporan ODP');

    // Kepala laporan
    $writer->addRow(Row::fromValues(['LAPORAN ODP FTTH'], $st(['size' => 16, 'bold' => true])));
    $writer->addRow(Row::fromValues(['Dibuat: ' . $when->format('d/m/Y H:i') . ' WIB'], $st(['color' => '71717A'])));
    $writer->addRow(Row::fromValues(['Filter: ' . implode(' | ', $filters)], $st(['color' => '71717A'])));
    $writer->addRow(Row::fromValues(['']));

    $head = $st(['bold' => true, 'color' => 'FFFFFF', 'bg' => '18181B', 'align' => $C, 'wrap' => true]);
    $writer->addRow(Row::fromValues([
        'No', 'Area', 'PON', 'Lantai', 'No. ODP', 'Nama ODP', 'Lokasi', 'Status', 'Splitter 1', 'Splitter 2',
        'Kapasitas Port', 'Port Terpakai', 'Port Tersedia', 'Utilisasi', 'Pelanggan Terhubung',
    ], $head));

    $no = 0; $cur = null;
    $sub = ['n' => 0, 'cap' => 0, 'used' => 0];
    $all = ['n' => 0, 'cap' => 0, 'used' => 0];

    foreach ($q->lazy(500) as $o) {
        $area = $o->area ?: 'Tanpa area';
        if ($cur !== null && $cur !== $area) {
            $writer->addRow($summary('Subtotal ' . $cur, $sub['n'], $sub['cap'], $sub['used'], 'F4F4F5', '18181B'));
            $sub = ['n' => 0, 'cap' => 0, 'used' => 0];
        }
        $cur = $area;

        $no++;
        $sub['n']++; $sub['cap'] += $o->capacity; $sub['used'] += $o->used;
        $all['n']++; $all['cap'] += $o->capacity; $all['used'] += $o->used;

        $pk = $o->percent >= 90 ? 'bad' : ($o->percent >= 70 ? 'warn' : 'ok');
        $writer->addRow(new Row([
            Cell::fromValue($no, $center),
            Cell::fromValue($area, $text),
            Cell::fromValue($o->pon, $text),
            Cell::fromValue((int) $o->lantai, $center),
            Cell::fromValue((int) $o->nomor_odp, $center),
            Cell::fromValue($o->nama, $textB),
            Cell::fromValue((string) $o->lokasi, $text),
            Cell::fromValue($o->status, $statusStyle[$o->status] ?? $center),
            Cell::fromValue($o->splitter1_ratio, $center),
            Cell::fromValue($o->splitter2_ratio, $center),
            Cell::fromValue($o->capacity, $center),
            Cell::fromValue($o->used, $center),
            Cell::fromValue($o->free, $center),
            Cell::fromValue($o->capacity ? $o->used / $o->capacity : 0, $pctStyle[$pk]),
            Cell::fromValue($o->customers->sortBy('port_num')->map(fn ($c) => $c->name . ' (P' . $c->port_num . ')')->implode(', '), $wrap),
        ]));
    }

    if ($cur !== null) {
        $writer->addRow($summary('Subtotal ' . $cur, $sub['n'], $sub['cap'], $sub['used'], 'F4F4F5', '18181B'));
        $writer->addRow($summary('TOTAL KESELURUHAN', $all['n'], $all['cap'], $all['used'], '18181B', 'FFFFFF'));
    } else {
        $writer->addRow(Row::fromValues(['', 'Tidak ada data untuk filter ini.'], $st(['color' => '71717A'])));
    }

    $writer->close();

    return response()->download($tmp, $name, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ])->deleteFileAfterSend(true);
    }
}