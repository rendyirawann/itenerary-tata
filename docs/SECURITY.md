# Keamanan — Itenerary Tata

Ringkasan kontrol keamanan, dipetakan ke OWASP Top 10 (2021) dan ASVS L2.

## Header HTTP (`app/Http/Middleware/SecurityHeaders.php`)

| Header | Nilai |
|---|---|
| Content-Security-Policy | `default-src 'self'`; script `'self' 'unsafe-inline' 'unsafe-eval'` (Alpine butuh eval) + CDN & Google Maps; style `'self' 'unsafe-inline' https:`; img/font/media `'self' data: blob: https:`; connect `'self'` + Reverb ws/wss + Google Places + Photon; `frame-ancestors 'self'`; `form-action 'self'`; `base-uri 'self'`; `object-src 'none'`. Host Vite dev hanya di local. `SECURITY_CSP_REPORT_ONLY=true` untuk mode uji. |
| X-Content-Type-Options | `nosniff` |
| X-Frame-Options | `SAMEORIGIN` |
| Referrer-Policy | `strict-origin-when-cross-origin` |
| Permissions-Policy | fitur sensitif dimatikan; `geolocation=(self)` |
| Strict-Transport-Security | hanya bila `SECURITY_HSTS=true` **dan** request HTTPS |
| X-Powered-By | dihapus |
| Cache-Control | `no-store` untuk halaman HTML yang butuh login |

Tidak memakai COEP/COOP/CORP ketat agar aset & Safari tidak terblokir.

## OWASP Top 10

| Risiko | Kontrol |
|---|---|
| A01 Broken Access Control | `TripPolicy` di setiap aksi; `scopeBindings()` untuk route bersarang; `trip_day_id`/`activity_id` divalidasi `exists` terbatas pada trip yang sama; panel admin memakai permission Spatie; halaman "akun saya" admin memakai `ResolvesOwnAccount` (hanya akun sendiri). Tes IDOR di `tests/Feature/TripTest.php` dan `tests/Feature/AdminAccountSecurityTest.php`; `RouteIntegrityTest` memastikan tidak ada route ke method yang hilang. |
| A02 Cryptographic Failures | Password bcrypt; sesi terenkripsi (`SESSION_ENCRYPT=true`); cookie `Secure` di HTTPS; `APP_KEY` hanya di `.env`. |
| A03 Injection | Eloquent/query builder dengan binding; tidak ada SQL mentah dari input; `{!! !!}` hanya untuk SVG/JSON-LD statis; `SanitizeInput` membuang tag HTML berbahaya; `BlockSuspiciousRequests` menolak URL/query berpola serangan (`SECURITY_BLOCK_SUSPICIOUS`). |
| A04 Insecure Design | Ringkasan budget dihitung server; klaim atomik pengingat; pesan reset password generik (tidak membocorkan email terdaftar). |
| A05 Security Misconfiguration | `APP_DEBUG=false` di production; halaman error 5xx tanpa detail; document root `public/`; noindex untuk halaman privat & situs non-production. |
| A06 Vulnerable Components | `composer audit` & `npm audit` bersih saat setup (lihat CHANGELOG). Jalankan ulang tiap update. |
| A07 Identification & Auth Failures | Rate limit login per email+IP (`RATE_LIMIT_LOGIN`) + lockout bertahap; `session()->regenerate()` saat login; kebijakan password (min 8, huruf besar/kecil, angka; `uncompromised()` di production); `AuthenticateSession` untuk logout perangkat lain. |
| A08 Software & Data Integrity | Aset di-build Vite dengan hash; dependency terkunci (`composer.lock`, `package-lock.json`). Bila menambah CDN, pakai atribut `integrity` (SRI). |
| A09 Logging & Monitoring | Kanal `security` (harian, retensi `LOG_SECURITY_DAYS`=30): login sukses/gagal (identitas di-hash), logout, 403, reset password, penolakan anti-spam, perubahan anggota trip. |
| A10 SSRF | Server tidak mengambil URL dari input pengguna. Satu-satunya request keluar adalah verifikasi Turnstile ke host tetap. |

## CSRF & sesi

- Semua form POST memakai `@csrf`; axios mengirim `X-CSRF-TOKEN` dari `<meta name="csrf-token">`.
- Token disegarkan tiap 20 menit dan saat tab aktif lagi (`GET /session/token`), jadi tab yang lama terbuka di HP tidak terkena 419.
- Bila tetap 419: modal “Muat ulang” (AJAX) atau halaman error 419 (form biasa).
- Sesi disimpan di tabel `sessions` (driver database).

## Rate limit (`AppServiceProvider::configureRateLimiting`)

| Limiter | Kunci | Default/menit |
|---|---|---|
| `web` | user ID atau IP | `RATE_LIMIT_WEB`=300 |
| `write` | user ID atau IP | `RATE_LIMIT_WRITE`=120 |
| `login` | email+IP (plus 4× per IP) | `RATE_LIMIT_LOGIN`=5 |
| `password` | email+IP | `RATE_LIMIT_PASSWORD`=5 |
| `api` | user ID atau IP | `RATE_LIMIT_API`=60 |

Respons 429 menyertakan `Retry-After`. Di belakang proxy, isi `TRUSTED_PROXIES` agar IP asli terbaca.

## Anti-spam (login, daftar, lupa password)

- **Honeypot** (`SPAM_HONEYPOT_FIELD`): bila terisi, ditolak diam-diam.
- **Jebakan waktu:** form yang dikirim < `SPAM_MIN_SECONDS` (3 detik) atau tanpa token waktu terenkripsi ditolak. Manusia yang sangat cepat hanya diminta mengirim ulang.
- **Cloudflare Turnstile** opsional (`TURNSTILE_ENABLED=true` + key). CSP otomatis mengizinkan `challenges.cloudflare.com`.
- Email reset dibatasi oleh `throttle:password` dan throttle bawaan broker password (60 detik per email).

## Anti-defacement

- Semua route tulis berada di balik `auth` + Policy/permission; tidak ada upload publik.
- Web server melayani `public/` saja, tanpa directory listing, dan menolak file tersembunyi (lihat contoh Nginx di DEPLOYMENT.md).
- File `.env` tidak pernah di-commit; `.env.example` tanpa secret.

## Data rahasia

- Password akun Tata **tidak pernah** ada di repository. Seeder membacanya dari `SEED_ADMIN_PASSWORD` di `.env` server.
- Kunci Google Maps bersifat publik di browser. Wajib dibatasi dengan HTTP referrer di Google Cloud.
- Kunci VAPID privat hanya di `.env`.

## Checklist rutin

```bash
composer audit
npm audit --omit=dev
php artisan test
vendor/bin/phpstan analyse
```
