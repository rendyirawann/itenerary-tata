<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | The shipped policy is deliberately permissive: the Metronic theme relies
    | on inline scripts/styles and a few CDN plugins. It still blocks framing,
    | plugin objects and cross-origin form posts. Set SECURITY_CSP_ENABLED=false
    | if a third-party integration needs to be unblocked temporarily, or use
    | report-only mode while tightening `extra_hosts`.
    |
    */

    'csp' => [
        'enabled' => env('SECURITY_CSP_ENABLED', true),
        'report_only' => env('SECURITY_CSP_REPORT_ONLY', false),
        'upgrade_insecure' => env('SECURITY_CSP_UPGRADE_INSECURE', false),

        // Origin tambahan untuk script/style/connect/frame-src (pisah spasi).
        // mis. SECURITY_CSP_EXTRA_HOSTS="https://tiles.example.com"
        'extra_hosts' => array_filter(explode(' ', (string) env('SECURITY_CSP_EXTRA_HOSTS', ''))),

        // Host websocket Reverb yang diizinkan di connect-src (ws:// & wss://).
        'websocket_host' => trim((string) env('REVERB_HOST', ''), "\"' "),
        'websocket_port' => (string) env('REVERB_PORT', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Strict Transport Security
    |--------------------------------------------------------------------------
    |
    | Only sent over HTTPS. Keep this off until the production certificate is
    | confirmed working — the header is sticky in browsers for a full year.
    |
    */

    'hsts' => env('SECURITY_HSTS', false),

    /*
    |--------------------------------------------------------------------------
    | Suspicious Request Blocking
    |--------------------------------------------------------------------------
    |
    | Rejects URLs carrying unmistakable SQLi / traversal / XSS signatures.
    | Form bodies are never inspected, so normal content is unaffected.
    |
    */

    'block_suspicious' => env('SECURITY_BLOCK_SUSPICIOUS', true),

    /*
    |--------------------------------------------------------------------------
    | Rate Limits (requests per minute)
    |--------------------------------------------------------------------------
    */

    /*
    | Anti-spam form publik (login, daftar, lupa password).
    |  - honeypot_field : input tersembunyi; bot yang mengisinya ditolak diam-diam.
    |  - min_seconds    : form yang dikirim lebih cepat dari ini dianggap bot.
    */
    'spam' => [
        'honeypot_field' => env('SPAM_HONEYPOT_FIELD', 'website'),
        'min_seconds' => (int) env('SPAM_MIN_SECONDS', 3),
    ],

    /*
    | Cloudflare Turnstile (opsional, nonaktif secara default).
    */
    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'rate_limits' => [
        // Whole-app guard against scraping / flooding, keyed by user or IP.
        'web' => (int) env('RATE_LIMIT_WEB', 300),

        // Login attempts per IP+username, on top of the per-account lockout.
        'login' => (int) env('RATE_LIMIT_LOGIN', 5),

        // Password reset / verification e-mail sending.
        'password' => (int) env('RATE_LIMIT_PASSWORD', 5),

        // Write operations (POST/PUT/PATCH/DELETE) per authenticated user.
        // Cukup longgar untuk centang-centang cepat di halaman trip.
        'write' => (int) env('RATE_LIMIT_WRITE', 120),

        // JSON API surface.
        'api' => (int) env('RATE_LIMIT_API', 60),
    ],

];
