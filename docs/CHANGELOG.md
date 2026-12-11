# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [1.1.0] — 2026-12-11

### Ditambahkan
- Menu pilihan setelah login ala profil Netflix (`/menu`): **Trip Saya**, **Panel Admin**, dan **Trip Baru**, dengan hati pink melayang. User tanpa akses panel admin langsung ke daftar trip.
- Tautan "Trip Saya" dan "Ganti menu" di panel admin, serta "Ganti menu" di menu akun aplikasi trip.
- Tombol hapus yang mudah ditemukan untuk hari (di samping tombol ubah), tiap pengeluaran, dan trip (menu trip). Semua tetap lewat dialog konfirmasi.
- Saran tempat saat mengetik **Tujuan** di form trip (Google Places bila `GOOGLE_MAPS_API_KEY` diisi, selain itu OpenStreetMap/Photon). Ketik manual tetap bisa.
- Semua dropdown panel admin bisa dicari (select2), termasuk di dalam modal tambah/ubah user dan ban.
- Jaring pengaman layar kosong: bila skrip gagal dimuat (mis. sinyal lemah), muncul kartu "Muat ulang" alih-alih halaman putih.

### Diubah
- Saran lokasi bergaya Google Maps: ikon pin bulat, bagian yang cocok dengan ketikan ditebalkan, alamat abu-abu.
- Hasil OpenStreetMap memakai nama lokal (mis. "Nusa Tenggara Timur"), bukan terjemahan Inggris dari bahasa browser.
- Aplikasi sepenuhnya privat (khusus Tata): `/` selalu ke halaman masuk, tanpa beranda publik. `robots.txt` menolak seluruh situs dan `sitemap.xml` kosong.
- Halaman masuk kembali ke `/admin/login` (juga `/admin/register`, `/admin/forgot-password`, `/admin/reset-password`). Alamat pendek `/login` dan lainnya dialihkan sementara (302).
- Setelah login diarahkan ke menu pilihan, atau ke halaman yang tadi dituju.

### Dihapus
- `SampleTripSeeder`. Seeder kini hanya berisi data master (role & permission) dan akun Tata, tanpa data dummy.

### Diperbaiki
- Header panel admin tidak lagi terpotong di layar 320px.
- Hari yang dihapus tidak lagi muncul kembali setelah trip diubah; tanggal pulang mengikuti jumlah hari.
- Tidak ada lagi "Unhandled Promise Rejection" di console Safari saat dialog konfirmasi menutup (transisi Alpine yang dibatalkan).
- Kelola User: aksi Detail/Ubah/Hapus/Ban kini mengikuti permission. Sebelumnya hanya muncul untuk username `superadmin`, jadi akun Tata tidak melihat aksi apa pun.
- Kelola User: akun sendiri tidak bisa dihapus (satuan maupun massal) agar pemilik tidak terkunci dari aplikasinya.
- Kelola User: filter role sekarang benar-benar menyaring (dulu mengirim ID padahal server mencocokkan nama role).
- Safari dengan "Blokir Semua Cookie": akses `localStorage` yang melempar error tidak lagi mengganggu halaman.
- Safari iPhone tidak lagi memperbesar halaman saat kolom isian panel admin disentuh (font input minimal 16px di layar HP).
- Tombol kecil diperbesar agar mudah disentuh: pilihan nominal cepat (50 rb, 1 jt, …) dan "+ Catat" pengeluaran.
- Ikon beranda di breadcrumb Kelola User & Role mengarah ke `index.html` (404); kini ke dashboard.

## [1.0.0] — 2026-12-11

### Ditambahkan
- Aplikasi **Itenerary Tata**: trip, jadwal per hari otomatis, kegiatan tanpa batas (jam, lokasi dari → ke, kategori, estimasi biaya, catatan), checklist selesai, catatan pengeluaran per kegiatan/umum, budget trip, dan teman trip.
- Pencarian lokasi Google Places (opsional) / OpenStreetMap Photon, dengan input manual dan link rute Google Maps.
- Pengingat: scheduler `itinerary:send-reminders`, Web Push (service worker), lonceng notifikasi, email opsional, ekspor kalender `.ics` dengan alarm, dan zona waktu per trip.
- UI mobile-first pink-putih bertema hati (Tailwind v4 + Alpine via Vite), semua dropdown bisa dicari, ramah Safari/iOS, bisa dipasang ke Layar Utama (PWA).
- Logo, favicon, ikon aplikasi, gambar OG, dan `site.webmanifest` baru.
- SEO: meta lengkap, JSON-LD, `robots.txt` & `sitemap.xml` dinamis, noindex untuk halaman privat & non-production.
- Halaman error mandiri 400–504 berbahasa Indonesia; format error JSON konsisten.
- Anti-spam (honeypot, jebakan waktu, Turnstile opsional), refresh token CSRF, kanal log `security`.
- Seeder Superadmin (Tata) yang membaca kredensial dari `.env`, plus `SampleTripSeeder` dari catatan perjalanan.
- Feature test (49 test), Pint, Larastan level 5, ESLint + Prettier.
- Dokumentasi: README, DEPLOYMENT, ARCHITECTURE, DATABASE, SECURITY.

### Diubah
- Identitas aplikasi dari template dasar menjadi Itenerary Tata (nama, locale `id`, zona waktu Asia/Jakarta).
- Halaman login/daftar/lupa password pindah ke `/login`, `/register`, `/forgot-password` (alamat `/admin/...` lama dialihkan permanen).
- Setelah login diarahkan ke **Trip saya**; panel admin tetap di `/admin/dashboard` dengan tema pink.
- Header keamanan & CSP disesuaikan (tanpa CORP ketat, host websocket eksplisit) agar aman di Safari.

### Keamanan
- Dependency Composer diperbarui dalam batas versi: `composer audit` dari 131 advisory menjadi 0. `npm audit --omit=dev`: 0.
- Password seeder bawaan template yang tertulis di kode dihapus.
- Panel admin "akun saya" (profil, keamanan, avatar) hanya bisa membuka/mengubah akun milik sendiri; sebelumnya `{id}` di URL bisa diarahkan ke akun lain (IDOR, warisan template).
- Nama file avatar memakai ekstensi dari isi file, bukan nama kiriman klien.
- Detail exception di respons JSON panel admin hanya muncul saat `APP_DEBUG=true`.
- Route resource admin yang menunjuk method tidak ada (mis. `/admin/users/create`) dibatasi, dan ID berformat salah kini 404, bukan 500.
- Dependency dev npm (Vite, ws, launch-editor) ditambal; `npm audit` 0.
