<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat akun Superadmin awal.
 *
 * Kredensial dibaca dari .env (SEED_ADMIN_*). Jika password kosong, password
 * acak dibuat dan ditampilkan sekali di terminal — tidak pernah di-hardcode
 * agar tidak bocor lewat repository.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);

        $email = (string) env('SEED_ADMIN_EMAIL', 'admin@example.com');
        $password = (string) env('SEED_ADMIN_PASSWORD', '');
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(16);
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => (string) env('SEED_ADMIN_NAME', 'Administrator'),
                'username' => (string) env('SEED_ADMIN_USERNAME', 'admin'),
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
