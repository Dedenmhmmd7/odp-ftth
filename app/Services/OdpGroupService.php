<?php

namespace App\Services;

use App\Models\Odp;

class OdpGroupService
{
    public static function renumber(?string $area, string $pon, int $lantai): void
    {
        $rows = Odp::inGroup($area, $pon, $lantai)
            ->orderBy('urutan')->orderBy('nomor_odp')->orderBy('id')
            ->lockForUpdate()->get();

        foreach ($rows as $i => $o) {
            $n = $i + 1;
            $changes = [];
            if ($o->urutan != $n) $changes['urutan'] = $n;
            if ($o->nomor_odp != $n) {
                $changes['nomor_odp'] = $n;
                if ($o->nama === $o->pon . ' ODP ' . $o->nomor_odp) {
                    $changes['nama'] = $o->pon . ' ODP ' . $n;
                }
            }
            if ($changes) $o->forceFill($changes)->save();
        }
    }
}