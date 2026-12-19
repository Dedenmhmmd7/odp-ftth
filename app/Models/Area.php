<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Area extends Model
{
    protected $fillable = ['name'];

    /** Daftar nama area untuk pilihan formulir dan filter. */
    public static function names(): array
    {
        return static::orderBy('name')->pluck('name')->all();
    }

    /** Tambahkan area yang muncul di data ODP tetapi belum ada di tabel (dipakai saat impor JSON). */
    public static function syncFromOdps(): void
    {
        $have = static::pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        foreach (DB::table('odps')->whereNotNull('area')->distinct()->pluck('area') as $n) {
            $k = mb_strtolower($n);
            if (!in_array($k, $have, true)) {
                static::create(['name' => $n]);
                $have[] = $k;
            }
        }
    }
}