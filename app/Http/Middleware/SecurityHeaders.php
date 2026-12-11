<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan browser untuk SEMUA respon (halaman, JSON, error).
 *
 * Sengaja dibuat lengkap (target grade A) tetapi longgar: tema admin butuh
 * inline script, Alpine.js butuh 'unsafe-eval', pencarian lokasi butuh
 * Google Maps/Photon, dan Reverb butuh websocket. Keamanan utama tetap di
 * server (validasi, auth, CSRF, policy), bukan di CSP yang mematikan fitur.
 *
 * Aman untuk Safari: tanpa nonce/strict-dynamic, tanpa COEP/COOP/CORP ketat,
 * dan host websocket ditulis eksplisit (Safari lama tidak menganggap ws://
 * sebagai 'self').
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Sembunyikan fingerprint PHP sedini mungkin (lihat juga expose_php=Off di php.ini).
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $headers->set('Permissions-Policy', $this->permissionsPolicy());
        $headers->remove('X-Powered-By');
        $headers->remove('Server');

        if (config('security.hsts', false) && $request->secure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config('security.csp.enabled', true) && $this->isHtml($response)) {
            $header = config('security.csp.report_only', false)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            $headers->set($header, $this->policy());
        }

        // Halaman yang sudah login jangan pernah di-cache browser / proxy.
        if ($request->user() !== null && $this->isHtml($response)) {
            $headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html');
    }

    /**
     * Hanya mematikan fitur yang jelas tidak dipakai. Geolocation dibiarkan
     * untuk "lokasi saya" di pencarian lokasi.
     */
    private function permissionsPolicy(): string
    {
        return implode(', ', [
            'accelerometer=()',
            'camera=()',
            'display-capture=()',
            'geolocation=(self)',
            'gyroscope=()',
            'magnetometer=()',
            'microphone=()',
            'midi=()',
            'payment=()',
            'usb=()',
        ]);
    }

    private function policy(): string
    {
        $extra = $this->join((array) config('security.csp.extra_hosts', []));
        $cdn = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com';
        $maps = 'https://maps.googleapis.com https://*.googleapis.com https://*.gstatic.com';
        $places = 'https://places.googleapis.com ' . rtrim((string) config('itinerary.maps.photon_url'), '/');
        $dev = app()->environment('local') ? $this->viteDevHosts() : '';
        $sockets = $this->websocketHosts();
        // Cloudflare Turnstile hanya diizinkan bila diaktifkan.
        $turnstile = config('security.turnstile.enabled') ? ' https://challenges.cloudflare.com' : '';

        $directives = [
            "default-src 'self'",
            // 'unsafe-eval' dibutuhkan Alpine.js (evaluasi ekspresi x-data) dan
            // beberapa plugin tema admin.
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$cdn} {$maps}{$turnstile}{$dev}{$extra}",
            "style-src 'self' 'unsafe-inline' https:{$dev}{$extra}",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https:",
            "media-src 'self' data: blob: https:",
            "connect-src 'self' {$sockets} {$maps} {$places}{$turnstile}{$dev}{$extra}",
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "frame-src 'self' https://www.google.com https://maps.google.com{$turnstile}{$extra}",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ];

        if (config('security.csp.upgrade_insecure', false)) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /** Host Reverb (ws:// dan wss://) dari .env, ditulis eksplisit untuk Safari. */
    private function websocketHosts(): string
    {
        $host = (string) config('security.csp.websocket_host', '');
        $port = (string) config('security.csp.websocket_port', '');

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $hosts = [];

        foreach (array_unique(array_filter([$host, $appHost])) as $h) {
            $hosts[] = "ws://{$h}" . ($port !== '' ? ":{$port}" : '');
            $hosts[] = "wss://{$h}" . ($port !== '' ? ":{$port}" : '');
            $hosts[] = "wss://{$h}";
        }

        return implode(' ', array_unique($hosts));
    }

    /** Vite dev server (npm run dev) — hanya di APP_ENV=local. */
    private function viteDevHosts(): string
    {
        // CSP tidak menerima alamat IPv6 literal ([::1]); karena itu Vite
        // dipaksa listen di 127.0.0.1 (lihat vite.config.js).
        return ' http://localhost:5173 ws://localhost:5173 http://127.0.0.1:5173 ws://127.0.0.1:5173';
    }

    /**
     * @param  array<int, string>  $hosts
     */
    private function join(array $hosts): string
    {
        $hosts = array_filter(array_map('trim', $hosts));

        return $hosts === [] ? '' : ' ' . implode(' ', $hosts);
    }
}
