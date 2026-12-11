<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder utama: role & permission + akun Superadmin (Tata).
 *
 * Contoh trip dari catatan Tata tidak ikut otomatis; jalankan terpisah:
 *   php artisan db:seed --class=SampleTripSeeder --force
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
