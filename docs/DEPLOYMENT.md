# Panduan Deploy — Itenerary Tata

Panduan ini menjelaskan cara memasang aplikasi di server produksi dari nol sampai bisa dibuka Tata di iPhone, lalu cara meng-update-nya. Contoh perintah memakai **Ubuntu 22.04/24.04 + Nginx + PHP-FPM + PostgreSQL**. Untuk hosting lain (cPanel, Laragon, dsb.), langkahnya sama: yang berbeda hanya cara memasang PHP dan web server.

> **Ringkasnya:** isi `.env`, jalankan `composer install`, build aset, lalu `php artisan migrate --force` dan `php artisan db:seed --force`, pasang cron `schedule:run`, dan aktifkan HTTPS.

---

## 1. Kebutuhan server

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | 8.2+ (disarankan **8.4**) | ekstensi: `pgsql`/`pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `bcmath`, `intl`, `fileinfo`, `openssl`, `sockets` |
| PostgreSQL | 14+ | database utama |
| Composer | 2.x | |
| Node.js | 20+ | hanya untuk build aset (bisa juga build di laptop lalu upload `public/build`) |
| Nginx / Apache | terbaru | document root **harus** folder `public/` |
| HTTPS | wajib | Web Push & “Tambah ke Layar Utama” di iPhone hanya jalan di HTTPS |

Contoh pemasangan di Ubuntu:

```bash
sudo apt update
sudo apt install -y nginx postgresql git unzip \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-gd php8.4-bcmath php8.4-intl
# Composer: https://getcomposer.org/download/   Node 20: https://nodejs.org/
```

> Paket `php8.4-*` di Ubuntu biasanya dari PPA `ondrej/php` (`sudo add-apt-repository ppa:ondrej/php`).

## 2. Database PostgreSQL

```bash
sudo -u postgres psql
```

```sql
CREATE USER itenerary WITH PASSWORD 'ganti-dengan-password-kuat';
CREATE DATABASE itenerary_tata OWNER itenerary ENCODING 'UTF8';
\q
```

## 3. Ambil kode

```bash
sudo mkdir -p /var/www && cd /var/www
sudo git clone https://github.com/rendyirawann/itenerary-tata.git
sudo chown -R $USER:www-data itenerary-tata
cd itenerary-tata
```

## 4. Isi file `.env`

```bash
cp .env.example .env
nano .env
```

Nilai yang **wajib** diubah untuk produksi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kamu.com          # tanpa garis miring di akhir

LOG_STACK=daily
LOG_LEVEL=warning

DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=itenerary_tata
DB_USERNAME=itenerary
DB_PASSWORD=ganti-dengan-password-kuat

SESSION_SECURE_COOKIE=true

# Akun Superadmin Tata — dibaca oleh seeder (lihat langkah 6)
SEED_ADMIN_NAME="Tata"
SEED_ADMIN_USERNAME=tatacantik
SEED_ADMIN_EMAIL=tatacantik@gmail.com
SEED_ADMIN_PASSWORD=isi-password-di-sini     # hanya di .env server, JANGAN di-commit

# Email (untuk lupa password). Gmail: pakai App Password.
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=email-pengirim@gmail.com
MAIL_PASSWORD=app-password-gmail
MAIL_FROM_ADDRESS=email-pengirim@gmail.com
```

Lalu buat kunci aplikasi:

```bash
php artisan key:generate --force
```

> `.env` tidak boleh masuk git (sudah ada di `.gitignore`). Simpan cadangannya di tempat aman.

## 5. Install dependency & build aset

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build          # menghasilkan public/build
```

Tidak ada Node di server? Jalankan `npm ci && npm run build` di laptop, lalu upload folder `public/build` ke server.

## 6. Migrate & seeder (membuat tabel + akun Tata)

```bash
php artisan migrate --force
php artisan db:seed --force
```

`db:seed` menjalankan:

- **RolePermissionSeeder** — membuat role `Superadmin` & `admin` beserta permission.
- **SuperAdminSeeder** — membuat akun Tata (nama, username, email, dan password dari `SEED_ADMIN_*` di `.env`) dengan role **Superadmin**.
  - Aman dijalankan berulang: akun yang sudah ada tidak diduplikasi dan password-nya tidak ditimpa.
  - Jika `SEED_ADMIN_PASSWORD` kosong, seeder membuat password acak dan **menampilkannya sekali** di terminal. Catat, lalu ganti lewat menu Akun.

Setelah login berhasil, **hapus nilai `SEED_ADMIN_PASSWORD` dari `.env`** (cukup dikosongkan). Password sudah tersimpan ter-hash di database.

Tidak ada data dummy: setelah seeder, database hanya berisi akun Tata, role & permission, dan pengaturan bawaan. Semua trip dibuat sendiri dari aplikasi.

## 7. Izin folder & cache produksi

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

php artisan storage:link
php artisan optimize          # config:cache + route:cache + view:cache + event:cache
```

> Setiap kali `.env` diubah, jalankan lagi `php artisan optimize` (atau `php artisan config:clear` dulu). Nilai `.env` dibaca lewat file config, jadi tetap terbaca setelah di-cache.

## 8. Web server

### Nginx

`/etc/nginx/sites-available/itenerary-tata`:

```nginx
server {
    listen 80;
    server_name domain-kamu.com;
    root /var/www/itenerary-tata/public;
    index index.php;

    charset utf-8;
    client_max_body_size 10M;
    server_tokens off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Aset ber-hash dari Vite boleh di-cache lama.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { try_files $uri /index.php?$query_string; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Jangan pernah melayani file tersembunyi (.env, .git, dll).
    location ~ /\.(?!well-known).* { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/itenerary-tata /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Header keamanan (CSP, X-Frame-Options, dll.) sudah dikirim oleh aplikasi, jadi **tidak perlu** ditambahkan lagi di Nginx (header ganda bisa membuat CSP bentrok).

### Apache

Arahkan `DocumentRoot` ke `public/` dan aktifkan `mod_rewrite`. File `public/.htaccess` bawaan Laravel sudah menangani routing. Matikan directory listing (`Options -Indexes`).

## 9. HTTPS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d domain-kamu.com
```

Setelah HTTPS aktif dan stabil, aktifkan HSTS di `.env` lalu `php artisan optimize`:

```dotenv
SECURITY_HSTS=true
```

> HSTS diingat browser lama (1 tahun). Aktifkan hanya bila domain dipastikan selalu HTTPS.

### Di belakang Cloudflare / reverse proxy

Agar IP asli pengunjung terbaca (penting untuk rate limit login):

```dotenv
TRUSTED_PROXIES=*        # atau daftar IP proxy, dipisah koma
```

Di Cloudflare pakai mode SSL **Full (strict)**.

## 10. Cron untuk pengingat (wajib)

Pengingat kegiatan dikirim oleh scheduler setiap menit (`itinerary:send-reminders`). Tambahkan cron:

```bash
crontab -e
```

```cron
* * * * * cd /var/www/itenerary-tata && php artisan schedule:run >> /dev/null 2>&1
```

Cek: `php artisan schedule:list` harus menampilkan `itinerary:send-reminders`.

Tidak ada job antrean (queue) yang wajib, jadi worker tidak diperlukan.

## 11. Notifikasi Web Push (pengingat di HP)

1. Buat pasangan kunci VAPID **sekali** di server:

   ```bash
   php artisan webpush:vapid
   ```

   Perintah ini menulis `VAPID_PUBLIC_KEY` dan `VAPID_PRIVATE_KEY` ke `.env`. Isi juga `VAPID_SUBJECT="mailto:email-kamu@gmail.com"`, lalu `php artisan optimize`.

   > Di Windows/XAMPP perintah ini bisa gagal (“Unable to create the key”). Set dulu `OPENSSL_CONF` ke `C:\xampp\php\extras\ssl\openssl.cnf`.

2. **Di iPhone/iPad (Safari):**
   - Buka situs → tombol **Bagikan** → **Tambah ke Layar Utama**.
   - Buka aplikasi dari ikon di Layar Utama → menu **Akun** → **Aktifkan** notifikasi.
   - Butuh iOS 16.4+. Tanpa langkah ini, pengingat tetap muncul saat aplikasi terbuka.

3. Cadangan paling andal di iPhone: menu trip → **Simpan ke Kalender** (file `.ics` dengan alarm).

Jangan membuat ulang kunci VAPID setelah dipakai, karena semua perangkat harus mengaktifkan ulang notifikasi.

## 12. Google Maps (opsional)

Pencarian lokasi dipakai di **Tujuan** (form trip) dan lokasi **dari → ke** kegiatan. Tanpa key, saran tempat memakai OpenStreetMap (Photon), gratis. Data Google (nama tempat, alamat, dan koordinat seperti di aplikasi Google Maps) baru muncul setelah key diisi. Skrip Google Maps hanya dimuat saat kamu mulai mengetik di kolom lokasi, jadi tidak memberatkan halaman lain. Untuk memakai Google:

1. Di Google Cloud Console aktifkan **Maps JavaScript API** dan **Places API (New)**.
2. Buat API key dan batasi:
   - **Application restriction:** HTTP referrers → `https://domain-kamu.com/*`.
   - **API restriction:** dua API di atas saja.
3. Isi `.env`:

   ```dotenv
   GOOGLE_MAPS_API_KEY=key-kamu
   MAPS_PROVIDER=           # kosong = otomatis pakai google bila key ada
   ```

4. `php artisan optimize`.

## 13. Pengecekan setelah deploy

```bash
php artisan about                      # environment production, debug OFF
php artisan migrate:status
curl -I https://domain-kamu.com        # 200 + header Content-Security-Policy
curl https://domain-kamu.com/robots.txt
```

Di browser:

- [ ] Membuka domain langsung diarahkan ke halaman masuk `/admin/login`, ikon pink muncul.
- [ ] Login dengan `tatacantik` → muncul menu pilihan (Trip Saya / Panel Admin / Trip Baru).
- [ ] Buat trip, tambah kegiatan, centang, catat pengeluaran.
- [ ] Console browser (F12) tanpa error merah.
- [ ] Di iPhone: Tambah ke Layar Utama → aktifkan notifikasi.

## 14. Update aplikasi

```bash
cd /var/www/itenerary-tata
php artisan down --refresh=15
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

Menjalankan `php artisan db:seed --force` lagi aman: akun yang sudah ada tidak diubah.

## 15. Backup

```bash
# Harian via cron, simpan 14 hari
pg_dump -U itenerary -h 127.0.0.1 itenerary_tata | gzip > /var/backups/itenerary_$(date +%F).sql.gz
find /var/backups -name 'itenerary_*.sql.gz' -mtime +14 -delete
```

Simpan juga salinan `.env` (berisi APP_KEY & kunci VAPID) di tempat aman. Tanpa APP_KEY yang sama, sesi dan data terenkripsi tidak bisa dibaca.

## 16. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| Halaman 500 putih setelah deploy | Cek `storage/logs/laravel-*.log`; biasanya izin `storage/` atau `APP_KEY` kosong |
| “Halaman sudah terlalu lama dibuka” (419) | Sesi habis; muat ulang. Pastikan `SESSION_DOMAIN` sesuai domain dan `SESSION_SECURE_COOKIE=true` hanya di HTTPS |
| Login selalu gagal setelah ganti domain | Jalankan `php artisan optimize:clear`, lalu hapus cookie lama |
| Pengingat tidak muncul | Cron `schedule:run` belum terpasang, atau zona waktu trip salah (Bajo/Bali/Lombok = WITA) |
| Notifikasi iPhone tidak bisa diaktifkan | Harus HTTPS, iOS 16.4+, dan aplikasi dibuka dari ikon Layar Utama |
| Pencarian lokasi kosong | Server/HP tidak bisa menghubungi photon.komoot.io atau key Google salah. Ketik manual tetap bisa |
| Panel admin error saat logout perangkat lain | `BROADCAST_CONNECTION=reverb` tapi Reverb tidak berjalan → set `log` |
