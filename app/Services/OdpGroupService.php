<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Odp;

class OdpGroupService
{
    /** Nomori ulang satu grup (pon, lantai). Harus dipanggil di dalam transaksi. */
    public static function renumber(string $pon, int $lantai): void
    {
        $rows = Odp::where('pon', $pon)->where('lantai', $lantai)
            ->orderBy('urutan')->orderBy('nomor_odp')->orderBy('id')
            ->lockForUpdate()->get();

        $changes = [];
        foreach ($rows as $i => $o) {
            $n = $i + 1;
            $name = "{$pon} ODP {$n}";
            if ($o->nama !== '' && $o->nama !== $name) {
                $changes[] = "{$o->nama} → {$name}";
            }
            if ($o->urutan != $n || $o->nomor_odp != $n || $o->nama !== $name) {
                $o->forceFill(['urutan' => $n, 'nomor_odp' => $n, 'nama' => $name])->save();
            }
        }
        if ($changes) {
            ActivityLog::record('RENUMBER', "{$pon} / Lantai {$lantai}", implode('; ', array_slice($changes, 0, 15)));
        }
    }
}
