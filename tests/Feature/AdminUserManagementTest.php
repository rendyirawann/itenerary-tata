<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Kelola user di panel admin: aksi mengikuti permission (bukan username
 * tertentu) dan pemilik tidak bisa menghapus akunnya sendiri.
 */
class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $user = User::factory()->create(['username' => 'tatacantik']);
        $user->assignRole(Role::findOrCreate('Superadmin', 'web'));

        return $user;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function userRows(User $actor): array
    {
        return $this->actingAs($actor)
            ->getJson(route('get-users'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json('data');
    }

    public function test_superadmin_dengan_username_apa_pun_melihat_aksi_user(): void
    {
        $owner = $this->superadmin();
        $other = User::factory()->create();

        $rows = collect($this->userRows($owner))->keyBy('id');

        $otherActions = $rows[$other->id]['action'];
        $this->assertStringContainsString('btn-edit', $otherActions);
        $this->assertStringContainsString('Modal_Hapus_Data', $otherActions);
        $this->assertStringContainsString('openBanModal', $otherActions);

        $ownActions = $rows[$owner->id]['action'];
        $this->assertStringContainsString('btn-edit', $ownActions);
        $this->assertStringNotContainsString('Modal_Hapus_Data', $ownActions);
        $this->assertStringNotContainsString('openBanModal', $ownActions);
    }

    public function test_filter_role_menyaring_berdasarkan_nama_role(): void
    {
        $owner = $this->superadmin();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $ids = collect(
            $this->actingAs($owner)
                ->getJson(route('get-users', ['filterrole' => 'admin']), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertSame([$admin->id], $ids);
    }

    public function test_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $owner = $this->superadmin();

        $this->actingAs($owner)
            ->deleteJson(route('users.destroy', $owner->id))
            ->assertOk()
            ->assertJsonPath('error', 'Kamu tidak bisa menghapus akunmu sendiri.');

        $this->assertModelExists($owner);
    }

    public function test_hapus_massal_menolak_bila_akun_sendiri_ikut_dicentang(): void
    {
        $owner = $this->superadmin();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->postJson(route('users.mass-delete'), ['ids' => [$owner->id, $other->id]])
            ->assertOk()
            ->assertJsonPath('status', 'error');

        $this->assertModelExists($owner);
        $this->assertModelExists($other);
    }

    public function test_superadmin_tetap_bisa_menghapus_user_lain(): void
    {
        $owner = $this->superadmin();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->deleteJson(route('users.destroy', $other->id))
            ->assertOk()
            ->assertJsonMissingPath('error');

        $this->assertModelMissing($other);
    }
}
