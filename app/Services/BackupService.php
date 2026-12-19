<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BackupService
{
    public static function export(): array
    {
        $custs = DB::table('customers')->get()->groupBy('odp_id');
        $list = DB::table('odps')->get()->map(function ($o) use ($custs) {
            $a = (array) $o;
            $a['customers'] = ($custs[$o->id] ?? collect())->map(fn ($c) => (array) $c)->values()->all();

            return $a;
        })->all();

        return ['version' => 1, 'exported_at' => now()->toIso8601String(), 'odpList' => $list];
    }

    public static function import(string $raw): int
    {
        // Tahap 1: parse + validasi. Data lama belum disentuh.
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (trim($raw) === '') {
            throw new InvalidArgumentException('Berkas kosong.');
        }
        $data = json_decode($raw, true);
        if (! is_array($data)) {
            throw new InvalidArgumentException('Berkas bukan JSON yang valid.');
        }
        if (! isset($data['odpList']) || ! is_array($data['odpList'])) {
            throw new InvalidArgumentException('Properti odpList wajib ada.');
        }
        [$odps, $custs] = self::normalize($data);

        // Tahap 2: ganti data dalam satu transaksi (+ snapshot sebelum diganti).
        SnapshotService::wrap(function () use ($odps, $custs) {
            DB::table('customers')->delete();
            DB::table('odps')->delete();
            foreach (array_chunk($odps, 500) as $c) {
                DB::table('odps')->insert($c);
            }
            foreach (array_chunk($custs, 500) as $c) {
                DB::table('customers')->insert($c);
            }
            foreach (DB::table('odps')->whereNull('deleted_at')->select('area', 'pon', 'lantai')->distinct()->get() as $g) {
                OdpGroupService::renumber($g->area, $g->pon, (int) $g->lantai);
            }
            \App\Models\Area::syncFromOdps();
            ActivityLog::record('IMPORT_JSON', 'Data', count($odps).' ODP, '.count($custs).' pelanggan');
        });

        return count($odps);
    }

    private static function s($v): string
    {
        // decode entitas HTML bawaan prototipe (&amp; dst), simpan mentah
        return html_entity_decode(trim((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function ts($v): ?string
    {
        if (! $v) {
            return null;
        }
        try {
            return Carbon::parse($v)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function normalize(array $d): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $valid = ['1:4', '1:8', '1:16'];
        $odps = [];
        $custs = [];
        $map = [];
        $seen = [];

        $addCust = function (array $c, int $odpId, ?string $odpDeleted) use (&$custs, &$seen, $now) {
            $port = (int) ($c['port_num'] ?? $c['port'] ?? $c['portNum'] ?? 0);
            if ($port < 1) {
                return;
            }
            $del = self::ts($c['deleted_at'] ?? null) ?? (! empty($c['deleted']) ? $now : null) ?? $odpDeleted;
            if (! $del) {
                if (isset($seen["$odpId|$port"])) {
                    return;
                }
                $seen["$odpId|$port"] = true;
            }
            $custs[] = [
                'id' => count($custs) + 1,
                'odp_id' => $odpId,
                'port_num' => $port,
                'customer_code' => self::s($c['customer_code'] ?? $c['custId'] ?? $c['customerCode'] ?? ''),
                'name' => self::s($c['name'] ?? $c['nama'] ?? ''),
                'service_number' => self::s($c['service_number'] ?? $c['noLayanan'] ?? $c['serviceNumber'] ?? ''),
                'remarks' => self::s($c['remarks'] ?? $c['keterangan'] ?? '') ?: null,
                'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $del,
            ];
        };

        foreach (array_values($d['odpList']) as $i => $o) {
            if (! is_array($o)) {
                continue;
            }
            $id = count($odps) + 1;
            $map[(string) ($o['id'] ?? $i)] = $id;

            $s1 = $o['splitter1_ratio'] ?? $o['splitter1'] ?? null;
            $s2 = $o['splitter2_ratio'] ?? $o['splitter2'] ?? null;
            $r1 = in_array($s1, $valid, true) ? $s1 : '1:8';
            $r2 = ($s2 === null || $s2 === '' || strtoupper((string) $s2) === 'NONE') ? 'NONE' : (in_array($s2, $valid, true) ? $s2 : '1:8');
            $st = strtoupper((string) ($o['status'] ?? 'ACTIVE'));
            $st = in_array($st, ['ACTIVE', 'MAINTENANCE', 'FAULT', 'OFFLINE', 'EMPTY'], true) ? $st : 'ACTIVE';
            $nomor = (int) ($o['nomor_odp'] ?? $o['nomorOdp'] ?? $o['nomor'] ?? $o['no'] ?? $id);
            $deleted = self::ts($o['deleted_at'] ?? null) ?? (! empty($o['deleted']) ? $now : null);

            $odps[] = [
                'id' => $id,
                'pon' => self::s($o['pon'] ?? 'PON 1'),
                'lantai' => (int) ($o['lantai'] ?? 1),
                'nomor_odp' => $nomor,
                'nama' => self::s($o['nama'] ?? $o['name'] ?? '') ?: (self::s($o['pon'] ?? 'PON 1') . ' ODP ' . $nomor),
                'lokasi' => self::s($o['lokasi'] ?? ''),
                'area' => (function () use ($o) { $a = self::s($o['area'] ?? ''); if ($a === 'Grage City Mall') $a = 'Grage City Hub'; return $a !== '' ? mb_substr($a, 0, 60) : null; })(),
                'status' => $st,
                'urutan' => (int) ($o['urutan'] ?? $nomor),
                'splitter1_ratio' => $r1,
                'splitter2_ratio' => $r2,
                'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $deleted,
            ];

            foreach (($o['customers'] ?? []) as $c) {
                if (is_array($c)) {
                    $addCust($c, $id, $deleted);
                }
            }
        }

        foreach (($d['customerList'] ?? $d['customers'] ?? []) as $c) {
            if (! is_array($c)) {
                continue;
            }
            $key = (string) ($c['odpId'] ?? $c['odp_id'] ?? '');
            if (isset($map[$key])) {
                $odpDel = $odps[$map[$key] - 1]['deleted_at'];
                $addCust($c, $map[$key], $odpDel);
            }
        }

        return [$odps, $custs];
    }
}
