---
name: deployment
description: Deploy atau update Itenerary Tata di server produksi (env, composer, build, migrate, seeder Superadmin, cron, HTTPS, VAPID, Google Maps).
---

# Deployment

Panduan lengkap: `docs/DEPLOYMENT.md`. Ringkasnya:

1. Server membutuhkan:
   - PHP 8.4 (pgsql, mbstring, xml, curl, zip, gd, bcmath, intl);
   - PostgreSQL, Composer, dan Node 20 (atau build di lokal);
   - Nginx dengan root `public/`;
   - HTTPS.
2. Isi `.env`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`;
   - `DB_*`, `SESSION_SECURE_COOKIE=true`, `LOG_STACK=daily`;
   - `SEED_ADMIN_*` (password hanya di server);
   - `MAIL_*`.
   Lalu `php artisan key:generate --force`.
3. Install & build:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```

4. Migrasi & seeder:

   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```

   - Seeder idempoten: akun yang ada tidak ditimpa.
   - Hanya data master (role & permission) + akun Tata; tidak ada data dummy.
5. Izin & cache:
   - `storage/` dan `bootstrap/cache` writable oleh web server.
   - `php artisan storage:link && php artisan optimize`.
6. Cron wajib: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`.
7. Web Push: `php artisan webpush:vapid` sekali, isi `VAPID_SUBJECT`. iPhone perlu “Tambah ke Layar Utama”.
8. Setelah HTTPS stabil: `SECURITY_HSTS=true`. Di belakang Cloudflare/proxy: `TRUSTED_PROXIES`.
9. Update:

   ```bash
   php artisan down
   git pull
   composer install --no-dev -o
   npm ci && npm run build
   php artisan migrate --force
   php artisan optimize
   php artisan up
   ```

10. Jangan pernah meng-commit `.env`. Setelah login pertama, kosongkan `SEED_ADMIN_PASSWORD`.
