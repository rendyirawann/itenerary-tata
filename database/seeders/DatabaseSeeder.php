<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder utama: hanya data master (role & permission) dan akun Superadmin (Tata).
 *
 * Sengaja tanpa data dummy: trip, hari, kegiatan, dan pengeluaran dibuat
 * sendiri oleh Tata dari aplikasi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
