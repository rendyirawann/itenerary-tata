<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Itinerary\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Menu pilihan setelah login (ala profil Netflix): Trip Saya, Panel Admin,
 * dan Trip Baru. Hanya untuk user yang punya akses panel admin.
 */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $user = User::factory()->create(['name' => 'Tata Cantik']);
        $user->assignRole(Role::findOrCreate('Superadmin', 'web'));

        return $user;
    }

    public function test_tamu_diminta_login_dulu(): void
    {
        $this->get('/menu')->assertRedirect(route('login'));
    }

    public function test_beranda_membawa_user_yang_sudah_login_ke_menu(): void
    {
        $this->actingAs($this->superadmin())->get('/')->assertRedirect(route('portal'));
    }

    public function test_superadmin_melihat_tiga_pilihan(): void
    {
        $user = $this->superadmin();
        app(TripService::class)->create($user, ['title' => 'Labuan Bajo', 'timezone' => 'Asia/Makassar']);

        $this->actingAs($user)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('Mau ke mana, Tata?')
            ->assertSee(route('trips.index'), false)
            ->assertSee(route('dashboard'), false)
            ->assertSee(route('trips.create'), false)
            ->assertSee('1 trip tersimpan')
            ->assertSee('name="_token"', false);
    }

    public function test_user_tanpa_akses_admin_langsung_ke_daftar_trip(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('portal'))
            ->assertRedirect(route('trips.index'));
    }

    public function test_menu_tidak_diindeks(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('portal'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
