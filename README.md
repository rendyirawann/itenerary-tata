<p align="center">
  <img src="public/images/brand/logo.svg" alt="Itenerary Tata" width="280" />
</p>

<p align="center"><b>Planner trip penuh cinta 💗</b><br/>
Jadwal harian, lokasi, budget, pengeluaran, checklist, dan pengingat dalam satu aplikasi web yang nyaman di HP.</p>

---

## Fitur

- **Trip** dengan tujuan (saran tempat saat mengetik, atau ketik manual), tanggal, zona waktu tujuan (WIB/WITA/WIT, dll.), budget, dan catatan.
- **Jadwal per hari** (Day 1, Day 2, …) yang dibuat otomatis dari tanggal; kegiatan tanpa batas.
- **Kegiatan:** jam mulai–selesai, lokasi **dari → ke** (cari via Google Maps / OpenStreetMap atau ketik manual), kategori, estimasi biaya, catatan, dan rute di Google Maps.
- **Checklist:** centang kegiatan yang sudah selesai, progres per hari & per trip.
- **Pengeluaran:** banyak catatan per kegiatan (atau umum), ringkasan per kategori, sisa budget.
- **Pengingat:** notifikasi Web Push (termasuk iPhone yang dipasang ke Layar Utama), lonceng di aplikasi, email opsional, dan ekspor **.ics** dengan alarm.
- **Teman trip:** undang akun lain untuk ikut mengisi.
- Semua dropdown bisa dicari. Tampilan mobile-first, tema pink-putih dengan hati, dan aman di Safari.
- Panel admin (Superadmin) untuk pengguna, role, log aktivitas, dan pengaturan.

## Teknologi

Laravel 12 · PHP 8.4 · PostgreSQL · Blade + Alpine.js · Tailwind CSS v4 (Vite) · Spatie Permission · Web Push (VAPID).

## Menjalankan secara lokal

```bash
git clone https://github.com/rendyirawann/itenerary-tata.git
cd itenerary-tata
composer install
npm install
cp .env.example .env
php artisan key:generate
# isi DB_* dan SEED_ADMIN_PASSWORD di .env
php artisan migrate --seed                     # tabel + role + akun Tata (tanpa data dummy)
npm run build                                  # atau `npm run dev` saat mengembangkan
php artisan serve --port=8881
```

Buka http://127.0.0.1:8881 (otomatis ke halaman masuk `/admin/login`) dan masuk memakai `SEED_ADMIN_USERNAME` / `SEED_ADMIN_EMAIL` dengan password dari `.env`. Setelah masuk, Superadmin memilih tujuan di menu ala profil Netflix: Trip Saya, Panel Admin, atau Trip Baru.

Agar pengingat terkirim saat lokal: `php artisan schedule:work`.

## Perintah penting

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Menjalankan feature test |
| `vendor/bin/pint` | Merapikan gaya kode PHP |
| `vendor/bin/phpstan analyse` | Analisis statis (Larastan level 5) |
| `npm run lint` / `npm run format` | ESLint & Prettier untuk JS/CSS |
| `php artisan itinerary:send-reminders` | Kirim pengingat yang jatuh tempo (dijadwalkan tiap menit) |
| `composer audit` / `npm audit` | Cek kerentanan dependency |

## Dokumentasi

- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — langkah deploy ke server, seeder akun, cron, HTTPS, Web Push, Google Maps.
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — struktur kode & alur data.
- [docs/DATABASE.md](docs/DATABASE.md) — skema & ERD.
- [docs/SECURITY.md](docs/SECURITY.md) — kontrol keamanan.
- [docs/CHANGELOG.md](docs/CHANGELOG.md) — riwayat perubahan.

## Lisensi

Proyek pribadi. &copy; Itenerary Tata. All rights reserved.
