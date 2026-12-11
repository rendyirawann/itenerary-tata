<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat akun Superadmin awal (default: akun Tata).
 *
 * Nama, username, dan email punya default di config/itinerary.php dan bisa
 * ditimpa lewat .env (SEED_ADMIN_*). Password HANYA dari SEED_ADMIN_PASSWORD di .env
 * server — tidak pernah di-hardcode karena repository bersifat publik. Jika
 * kosong, password acak dibuat dan ditampilkan sekali di terminal.
 *
 * Aman dijalankan ulang: akun yang sudah ada tidak diubah passwordnya.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);

        $config = (array) config('itinerary.seed_admin');
        $email = mb_strtolower((string) ($config['email'] ?? 'tatacantik@gmail.com'));
        $password = (string) ($config['password'] ?? '');
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(16);
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => (string) ($config['name'] ?? 'Tata'),
                'username' => mb_strtolower((string) ($config['username'] ?? 'tatacantik')),
                'password' => $password,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        if (! $user->hasRole('Superadmin')) {
            $user->assignRole($role);
        }

        if ($user->wasRecentlyCreated) {
            $this->command?->info("Superadmin dibuat: {$email}");

            if ($generated) {
                $this->command?->warn("Password acak (simpan sekarang, tidak ditampilkan lagi): {$password}");
            }
        }
    }
}
