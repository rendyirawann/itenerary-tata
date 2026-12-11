<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Header keamanan dasar terpasang di setiap halaman HTML.
 */
class SecurityHeadersTest extends TestCase
{
    public function test_html_pages_send_security_headers(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringNotContainsString('[::1]', $csp, 'CSP tidak boleh berisi host IPv6 literal (tidak valid).');
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));
    }

    public function test_csp_can_run_in_report_only_mode(): void
    {
        config(['security.csp.report_only' => true]);

        $this->get('/admin/login')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeader('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_is_only_sent_over_https_when_enabled(): void
    {
        config(['security.hsts' => true]);

        $this->get('/admin/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/admin/login')->assertHeader('Strict-Transport-Security');
    }
}
