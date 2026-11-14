<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupCommand extends Command
{
    protected $signature = 'odp:backup';

    protected $description = 'Backup harian data ODP ke storage/app/backups (simpan 30 berkas terakhir)';

    public function handle(): int
    {
        $name = 'backups/odp-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($name, json_encode(BackupService::export(), JSON_UNESCAPED_UNICODE));

        $files = collect(Storage::disk('local')->files('backups'))->sort()->values();
        $files->slice(0, max(0, $files->count() - 30))->each(fn ($f) => Storage::disk('local')->delete($f));

        $this->info("Backup tersimpan: storage/app/{$name}");

        return self::SUCCESS;
    }
}
