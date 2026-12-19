<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->timestamps();
        });

        $names = collect(config('odp.areas', []))
            ->merge(DB::table('odps')->whereNotNull('area')->distinct()->pluck('area'))
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->values();

        $now = now();
        foreach ($names as $n) {
            DB::table('areas')->insert(['name' => $n, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};