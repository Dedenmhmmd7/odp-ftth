<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Odp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeTrashCommand extends Command
{
    protected $signature = 'odp:purge-trash';

    protected $description = 'Hapus permanen item recycle bin yang melewati masa simpan';

    public function handle(): int
    {
        $cut = now()->subDays((int) config('odp.trash_days', 30));
        $n = 0;

        DB::transaction(function () use ($cut, &$n) {
            $odpIds = Odp::onlyTrashed()->where('deleted_at', '<', $cut)->pluck('id');
            $n += Customer::withTrashed()->whereIn('odp_id', $odpIds)->forceDelete();
            $n += Odp::onlyTrashed()->whereIn('id', $odpIds)->forceDelete();
            $n += Customer::onlyTrashed()->where('deleted_at', '<', $cut)->forceDelete();
        });

        if ($n > 0) {
            ActivityLog::record('PURGE_TRASH', 'Recycle Bin', "{$n} item melewati ".config('odp.trash_days').' hari dan dihapus permanen');
        }
        $this->info("Dihapus permanen: {$n} item.");

        return self::SUCCESS;
    }
}
