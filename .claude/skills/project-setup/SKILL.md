---
name: project-setup
description: Menjalankan ulang (idempoten) setup proyek dari base Laravel ini — identitas, branding, keamanan, SEO, error page, standar kode, dokumentasi, Boost, skill, dan verifikasi. Pakai saat menurunkan proyek baru dari template ini atau mengaudit ulang Itenerary Tata.
---

# Setup proyek (idempoten)

Setiap langkah boleh dijalankan ulang. **Periksa dulu kondisi sekarang**, ubah hanya yang belum sesuai, dan jangan menghapus fitur, route, atau logika bisnis.

## Aturan kerja

- Tampilkan hasil deteksi identitas (nama app, slug, repo, DB, locale) sebelum mengubah apa pun.
- Kerjakan di branch `setup/<slug>` dan commit kondisi awal dulu.
- Audit dulu, baru ubah. Commit per bagian (Conventional Commits).
- Jangan tampilkan atau commit secret (`.env`, `APP_KEY`, password). `.env.example` tanpa nilai asli.
- Tidak boleh ada white screen, error 500, error JS console, pelanggaran CSP, aset 404, atau tombol mati.
- Jangan memasang skill/plugin dari sumber lain tanpa persetujuan.

## 1. Identitas

- `.env`: `APP_NAME`, `APP_DESCRIPTION`, `APP_URL`, `DB_DATABASE`, `SESSION_COOKIE`, `CACHE_PREFIX`.
- Kunci: `key:generate` dan kunci `REVERB_*` baru.
- Nama paket di `composer.json`/`package.json`, README.
- `config('app.name')` dipakai di semua view.
- Footer: `&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.`

## 2. Branding

- Logo: `logo.svg`, `logo-icon.svg`, `logo-light.svg`.
- Favicon set: ico, svg, png 16/32, apple-touch 180 full-bleed, android 192/512, maskable.
- `og-image.png` 1200×630 dan `site.webmanifest`.
- Cache busting `?v=filemtime`.

## 3. Header keamanan (grade A, longgar)

- CSP:
  - `default-src 'self'`;
  - script `'self' 'unsafe-inline'` + CDN (+ `'unsafe-eval'` bila Alpine);
  - style `'self' 'unsafe-inline' https:`;
  - img/font/media `'self' data: blob: https:`;
  - connect: Reverb + API + CDN;
  - `frame-ancestors 'self'`, `base-uri 'self'`, `form-action 'self'`, `object-src 'none'`;
  - Vite dev hanya di local; tanpa nonce/strict-dynamic; opsi `SECURITY_CSP_REPORT_ONLY`.
- Header lain:
  - `nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`;
  - Permissions-Policy minimal;
  - HSTS hanya bila `SECURITY_HSTS=true` dan HTTPS;
  - hapus `X-Powered-By`.
- Tanpa COEP/COOP/CORP ketat.

## 4. Rate limit

- Nilai dari `RATE_LIMIT_*`.
- Kunci: user ID (login), IP (tamu), email+IP (login).
- TrustProxies benar; 429 dengan `Retry-After`.

## 5. Anti-injection

- Binding di raw SQL; whitelist kolom sort.
- Audit `{!! !!}`; FormRequest; `$fillable`; aturan upload.
- `SECURITY_BLOCK_SUSPICIOUS` hanya memeriksa URL/query.

## 6. CSRF

- `@csrf` di semua form, meta token, header AJAX, tabel sessions.
- 419 → pesan + muat ulang; refresh token sebelum kedaluwarsa.

## 7. Anti-spam

- Honeypot + time-trap (< 3 detik ditolak) + rate limit di form publik.
- Turnstile di balik `TURNSTILE_ENABLED=false`.
- Throttle email.

## 8. Anti-defacement

- Docroot `public/`, tanpa directory listing.
- auth + otorisasi di semua route tulis.
- Catatan produksi; SRI untuk CDN.

## 9. SEO

- `config/seo.php` + `partials/seo.blade.php` (title "Halaman | NAMA", canonical, OG, Twitter, JSON-LD Organization/WebSite/WebApplication).
- `robots.txt` & `sitemap.xml` dinamis.
- noindex untuk auth/admin/error dan seluruh non-production.
- Satu h1, alt, lazy-load, beranda publik.

## 10. Error pages

- Layout mandiri (CSS inline, tanpa `@vite`/DB/auth) untuk 400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504, berbahasa Indonesia.
- 4xx menampilkan pesan `abort()`, 5xx tidak.
- 422 web & JSON.
- `lang/id/validation.php`; `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=id_ID`.
- `withExceptions` → JSON `{status, message, errors?}`.

## 11. OWASP / ASVS L2

- Kanal log `security` harian dengan retensi 30 hari.
- `composer audit` & `npm audit`; kebijakan password.
- Cegah IDOR; `preventSilentlyDiscardingAttributes`.
- Dokumentasikan di `docs/SECURITY.md`.

## 12. Standar kode

- Pint (commit "style: apply pint" terpisah), Larastan level ≥ 5, ESLint + Prettier, tanpa `console.log`.
- Controller tipis, FormRequest, Service, Policy, Enum, API Resource.
- `preventLazyLoading`.

## 13. Dokumentasi

- PHPDoc Indonesia; `.env.example` berkomentar; README.
- `docs/`: ARCHITECTURE, DATABASE (ERD Mermaid), SECURITY, DEPLOYMENT, CHANGELOG.
- API.md hanya bila `routes/api.php` berisi route.

## 14. Laravel Boost

```bash
composer require laravel/boost --dev
php artisan boost:install --guidelines --skills --mcp -n
```

- Set `boost.json` → `"agents": ["claude_code"]` sebelum install.
- Pastikan `.mcp.json` berisi server `laravel-boost`.
- Panduan khusus di `.ai/guidelines`, skill di `.ai/skills/<nama>/SKILL.md`, lalu `php artisan boost:update`.
- Bila diminta input interaktif yang tidak bisa dijawab: **berhenti dan minta pemilik menjalankan manual**.

## 15. CLAUDE.md & skill

- Bagian proyek (±100–150 baris) di luar blok `<laravel-boost-guidelines>`.
- Skill: laravel-feature, code-standards, security-review, validation-and-errors, ui-and-branding, seo-page, testing, deployment, project-setup.
- `.gitignore`:
  - commit: `CLAUDE.md`, `.ai/`, `.claude/skills/`, `.claude/settings.json`, `.mcp.json`;
  - abaikan: `.claude/settings.local.json`.

## 16. Verifikasi

- Install & build: `composer install`, `npm install`, `npm run build`.
- Cache: `optimize:clear`, `config:cache`, `route:cache`, `view:cache`, lalu bersihkan lagi.
- `migrate --pretend`, `route:list`.
- `pint --test`, `phpstan`, `composer audit`, `npm audit`, `php artisan test`.
- Server: `php artisan serve --port=8881` + `curl -I`.
- Cek browser: tanpa error CSP/console. Uji halaman error lewat route sementara.
- Grep nama lama & secret; validasi frontmatter skill.
- Tulis laporan akhir.
