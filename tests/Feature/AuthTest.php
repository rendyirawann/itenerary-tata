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
        foreach (['/login', '/forgot-password'] as $url) {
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

        $this->post('/login', ['email' => 'tatacantik', 'password' => 'Rahasia123', '_ts' => $this->timestamp()])
            ->assertRedirect(route('trips.index'));
        $this->assertAuthenticated();

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'TATA@example.com', 'password' => 'Rahasia123', '_ts' => $this->timestamp()])
            ->assertRedirect(route('trips.index'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_shows_generic_message(): void
    {
        $this->user();

        $this->from('/login')
            ->post('/login', ['email' => 'tatacantik', 'password' => 'salah', '_ts' => $this->timestamp()])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Akun atau password salah.']);
        $this->assertGuest();
    }

    public function test_honeypot_submissions_are_silently_rejected(): void
    {
        $this->user();

        $this->from('/login')
            ->post('/login', [
                'email' => 'tatacantik',
                'password' => 'Rahasia123',
                'website' => 'http://spam.example',
                '_ts' => $this->timestamp(),
            ])
            ->assertRedirect('/login')
            ->assertSessionHasNoErrors();
        $this->assertGuest();
    }

    public function test_too_fast_submissions_are_rejected(): void
    {
        $this->user();

        $this->from('/login')
            ->post('/login', ['email' => 'tatacantik', 'password' => 'Rahasia123', '_ts' => $this->timestamp(0)])
            ->assertRedirect('/login');
        $this->assertGuest();

        $this->from('/login')
            ->post('/login', ['email' => 'tatacantik', 'password' => 'Rahasia123'])
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_or_get_401(): void
    {
        $this->get('/trips')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        $this->getJson('/notifications')->assertUnauthorized()->assertJsonPath('status', 'error');
    }

    public function test_old_admin_login_url_redirects_permanently(): void
    {
        $this->get('/admin/login')->assertStatus(301)->assertRedirect('/login');
    }

    public function test_session_token_endpoint_returns_fresh_token(): void
    {
        $this->getJson('/session/token')->assertOk()->assertJsonStructure(['token']);
    }

    public function test_forgot_password_never_reveals_whether_email_exists(): void
    {
        $this->user();

        $known = $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tata@example.com', '_ts' => $this->timestamp()]);
        $unknown = $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'siapa@example.com', '_ts' => $this->timestamp(70)]);

        $message = 'Jika email terdaftar, link reset password sudah kami kirim. Cek inbox atau folder spam ya.';
        $known->assertSessionHas('status', $message);
        $unknown->assertSessionHas('status', $message);
    }
}
