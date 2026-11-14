<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SnapshotService
{
    /** Jalankan perubahan dalam satu transaksi database. */
    public static function wrap(callable $fn)
    {
        return DB::transaction($fn);
    }
}
