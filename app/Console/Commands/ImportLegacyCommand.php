<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class ImportLegacyCommand extends Command
{
    protected $signature = 'odp:import-legacy {file : Path berkas JSON dari prototipe}';

    protected $description = 'Impor massal JSON prototipe lama (normalisasi otomatis)';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error('Berkas tidak ditemukan.');

            return self::FAILURE;
        }
        try {
            $n = BackupService::import(file_get_contents($file));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Berhasil mengimpor {$n} ODP.");

        return self::SUCCESS;
    }
}
