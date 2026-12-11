<?php

/*
|--------------------------------------------------------------------------
| Trusted Proxies
|--------------------------------------------------------------------------
|
| Dibaca oleh middleware TrustProxies bawaan Laravel.
|
| Isi TRUSTED_PROXIES HANYA jika aplikasi berada di belakang nginx /
| Cloudflare / load balancer, agar IP asli pengunjung terbaca (penting untuk
| rate limit per IP). "*" = percayai proxy mana pun (pakai hanya bila server
| tidak bisa diakses langsung tanpa proxy). Kosongkan bila tanpa proxy, agar
| klien tidak bisa memalsukan IP lewat X-Forwarded-For.
|
*/

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'proxies' => match (true) {
        $proxies === '' => null,
        $proxies === '*' => '*',
        default => array_values(array_filter(array_map('trim', explode(',', $proxies)))),
    },
];
