<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Login (email/username), CSRF di form, honeypot & jebakan waktu,
 * serta perlindungan halaman untuk tamu.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function timestamp(int $secondsAgo = 10): string
    {
        return encrypt(now()->subSeconds($secondsAgo)->getTimestamp());
    }

    private function user(): User
    {
        return User::factory()->create([
            'username' => 'tatacantik',
            'email' => 'tata@example.com',
            'password' => 'Rahasia123',
        ]);
    }

    public function test_public_forms_have_csrf_token_and_antispam_fields(): void
    {
        foreach (['/admin/login', '/admin/forgot-password'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('name="_token"', false)
                ->assertSee('name="_ts"', false)
                ->assertSee('name="' . config('security.spam.honeypot_field') . '"', false);
        }
    }

    public function test_user_can_log_in_with_username_or_email(): void
    {
        $this->user();

        $this->post('/admin/login', ['email' => 'tatacantik', 'password' => 'Rahasia123', '_ts' => $this->timestamp()])
            ->assertRedirect(route('portal'));
        $this->assertAuthenticated();

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'TATA@example.com', 'password' => 'Rahasia123', '_ts' => $this->timestamp()])
            ->assertRedirect(route('portal'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_shows_generic_message(): void
    {
        $this->user();

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'tatacantik', 'password' => 'salah', '_ts' => $this->timestamp()])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Akun atau password salah.']);
        $this->assertGuest();
    }

    public function test_honeypot_submissions_are_silently_rejected(): void
    {
        $this->user();

        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'tatacantik',
                'password' => 'Rahasia123',
                'website' => 'http://spam.example',
                '_ts' => $this->timestamp(),
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasNoErrors();
        $this->assertGuest();
    }

    public function test_too_fast_submissions_are_rejected(): void
    {
        $this->user();

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'tatacantik', 'password' => 'Rahasia123', '_ts' => $this->timestamp(0)])
            ->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'tatacantik', 'password' => 'Rahasia123'])
            ->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_or_get_401(): void
    {
        $this->get('/trips')->assertRedirect('/admin/login');
        $this->get('/account')->assertRedirect('/admin/login');
        $this->getJson('/notifications')->assertUnauthorized()->assertJsonPath('status', 'error');
    }

    public function test_login_ada_di_admin_dan_alamat_pendek_dialihkan(): void
    {
        $this->assertSame(url('/admin/login'), route('login'));

        $this->get('/login')->assertStatus(302)->assertRedirect('/admin/login');
        $this->get('/forgot-password')->assertRedirect('/admin/forgot-password');
        $this->get('/reset-password/token-abc?email=tata%40example.com')
            ->assertRedirect(route('password.reset', ['token' => 'token-abc', 'email' => 'tata@example.com']));
    }

    public function test_beranda_selalu_meminta_login_dulu(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_setelah_login_kembali_ke_halaman_yang_dituju(): void
    {
        $this->user();

        $this->get('/account')->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => 'tatacantik', 'password' => 'Rahasia123', '_ts' => $this->timestamp()])
            ->assertRedirect('/account');
    }

    public function test_session_token_endpoint_returns_fresh_token(): void
    {
        $this->getJson('/session/token')->assertOk()->assertJsonStructure(['token']);
    }

    public function test_forgot_password_never_reveals_whether_email_exists(): void
    {
        $this->user();

        $known = $this->from('/admin/forgot-password')
            ->post('/admin/forgot-password', ['email' => 'tata@example.com', '_ts' => $this->timestamp()]);
        $unknown = $this->from('/admin/forgot-password')
            ->post('/admin/forgot-password', ['email' => 'siapa@example.com', '_ts' => $this->timestamp(70)]);

        $message = 'Jika email terdaftar, link reset password sudah kami kirim. Cek inbox atau folder spam ya.';
        $known->assertSessionHas('status', $message);
        $unknown->assertSessionHas('status', $message);
    }
}
