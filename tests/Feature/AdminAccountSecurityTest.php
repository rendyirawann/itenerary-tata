<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Halaman "akun saya" di panel admin tidak boleh dipakai untuk membaca atau
 * mengubah akun orang lain lewat {id} di URL.
 */
class AdminAccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function passwordPayload(User $user, string $newPassword): array
    {
        return [
            'email' => $user->email,
            'current_password' => 'password',
            'new_password' => $newPassword,
            'new_confirm_password' => $newPassword,
        ];
    }

    public function test_tidak_bisa_mengganti_password_akun_lain(): void
    {
        [$attacker, $victim] = User::factory()->count(2)->create();

        $this->actingAs($attacker)
            ->putJson("/admin/my-security/{$victim->getKey()}", $this->passwordPayload($attacker, 'rahasia-baru-123'))
            ->assertForbidden();

        $this->assertTrue(Hash::check('password', $victim->fresh()->password));
    }

    public function test_tidak_bisa_melihat_form_keamanan_akun_lain(): void
    {
        [$attacker, $victim] = User::factory()->count(2)->create();

        $this->actingAs($attacker)->getJson("/admin/my-security/{$victim->getKey()}/edit")->assertForbidden();
        $this->actingAs($attacker)->getJson("/admin/my-profile/{$victim->getKey()}/edit")->assertForbidden();
        $this->actingAs($attacker)->getJson("/admin/my-account/{$victim->getKey()}/avatar")->assertForbidden();
    }

    public function test_tidak_bisa_mengubah_profil_akun_lain(): void
    {
        [$attacker, $victim] = User::factory()->count(2)->create();

        $this->actingAs($attacker)
            ->putJson("/admin/my-profile/{$victim->getKey()}", [
                'name' => 'Diretas',
                'no_wa' => '081234567890',
                'email' => 'diretas@example.com',
            ])
            ->assertForbidden();

        $this->assertNotSame('Diretas', $victim->fresh()->name);
    }

    public function test_tidak_bisa_mengganti_avatar_akun_lain(): void
    {
        Storage::fake('public');
        [$attacker, $victim] = User::factory()->count(2)->create();

        $this->actingAs($attacker)
            ->post("/admin/my-account/{$victim->getKey()}/update-avatar", [
                'avatar' => UploadedFile::fake()->image('foto.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_avatar_berakhiran_php_ditolak(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        // Isinya gambar PNG, tetapi nama kirimannya .php.
        // Variabel $png dipertahankan agar file sementaranya tidak terhapus.
        $png = UploadedFile::fake()->image('avatar.png')->size(10);
        $file = new UploadedFile($png->getPathname(), 'shell.php', 'image/png', null, true);

        $this->actingAs($user)
            ->post("/admin/my-account/{$user->getKey()}/update-avatar", ['avatar' => $file], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->allFiles('user/avatar'));
    }

    public function test_bisa_mengganti_avatar_sendiri(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/admin/my-account/{$user->getKey()}/update-avatar", [
                'avatar' => UploadedFile::fake()->image('foto.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $avatar = (string) $user->fresh()->avatar;
        $this->assertMatchesRegularExpression('/\.(jpg|jpeg)$/', $avatar);
        Storage::disk('public')->assertExists('user/avatar/' . $avatar);
    }

    public function test_bisa_mengganti_password_sendiri(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson("/admin/my-security/{$user->getKey()}", $this->passwordPayload($user, 'rahasia-baru-123'))
            ->assertOk()
            ->assertJsonStructure(['success']);

        $this->assertTrue(Hash::check('rahasia-baru-123', $user->fresh()->password));
    }

    public function test_route_change_password_mengganti_password_sendiri(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('change.password'), $this->passwordPayload($user, 'rahasia-lain-456'))
            ->assertOk()
            ->assertJsonStructure(['success']);

        $this->assertTrue(Hash::check('rahasia-lain-456', $user->fresh()->password));
    }
}
