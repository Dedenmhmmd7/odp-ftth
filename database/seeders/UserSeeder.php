<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Odp;
use App\Models\User;
use App\Services\OdpGroupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [];
        foreach ([
            ['superadmin', 'Super Admin', 'superadmin'],
            ['admin', 'Admin', 'admin'],
            ['teknisi', 'Teknisi', 'teknisi'],
            ['user', 'User', 'user'],
        ] as [$username, $name, $role]) {
            $pw = Str::random(14);
            User::updateOrCreate(
                ['username' => $username],
                ['name' => $name, 'role' => $role, 'password' => $pw, 'must_change_password' => true]
            );
            $rows[] = [$username, $pw];
        }
        $this->command->warn('Password awal (catat sekarang, wajib diganti saat login pertama):');
        $this->command->table(['Username', 'Password'], $rows);

        // Data contoh hanya di lokal
        if (app()->environment('local') && Odp::count() === 0) {
            foreach ([1, 2] as $n) {
                Odp::create([
                    'pon' => 'PON 1', 'lantai' => 1, 'nomor_odp' => $n, 'urutan' => $n, 'nama' => '',
                    'lokasi' => 'PANEL LOADING DOCK ' . $n, 'status' => 'ACTIVE',
                    'splitter1_ratio' => '1:8', 'splitter2_ratio' => '1:8',
                ]);
            }
            OdpGroupService::renumber('PON 1', 1);
            $odp = Odp::first();
            foreach ([1, 2, 3] as $p) {
                Customer::create([
                    'odp_id' => $odp->id, 'port_num' => $p, 'customer_code' => sprintf('CUST-%03d', $p),
                    'name' => 'Pelanggan ' . $p, 'service_number' => '100293848' . $p, 'remarks' => 'Dedicated 100Mbps',
                ]);
            }
        }
    }
}