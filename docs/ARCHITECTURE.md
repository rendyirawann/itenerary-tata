# Arsitektur — Itenerary Tata

## Gambaran besar

```
Browser (Safari/Chrome, PWA)
  │  Blade + Alpine.js + Tailwind v4 (Vite)  ── resources/views, resources/js, resources/css
  │  axios (CSRF otomatis) ── JSON
  ▼
Laravel 12
  routes/web.php ── middleware (SecurityHeaders, SetRobotsTag, BlockSuspiciousRequests,
  │                 auth, forbid-banned-user, throttle, antispam)
  ▼
Controller tipis ── FormRequest (validasi + normalisasi) ── Policy (TripPolicy)
  ▼
Service (app/Services/Itinerary) ── Model Eloquent ── PostgreSQL
  ▼
API Resource (TripResource → payload JSON halaman trip)
```

Panel admin lama (Metronic, `/admin/*`, `resources/views/backend`) tetap ada untuk Superadmin dan memakai aset di `public/assets` (tanpa Vite), ditimpa warna pink lewat `public/assets/css/app-pink.css`.

## Folder penting

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers/Itinerary/` | Trip, hari, kegiatan, pengeluaran, anggota, notifikasi, push subscription |
| `app/Http/Requests/Itinerary/` | Validasi; `Concerns/NormalizesInput` membersihkan angka rupiah & string kosong |
| `app/Policies/TripPolicy.php` | Pemilik & teman trip boleh melihat/mengubah; hanya pemilik yang menghapus & mengatur anggota |
| `app/Services/Itinerary/` | `TripService` (hari otomatis, ringkasan budget), `ActivityService`, `ExpenseService`, `TripMemberService`, `ReminderService`, `CalendarExportService` |
| `app/Http/Resources/` | Bentuk JSON trip → hari → kegiatan → pengeluaran |
| `app/Enums/` | Kategori kegiatan/pengeluaran & offset pengingat (label + emoji Indonesia) |
| `app/Notifications/ActivityReminderNotification.php` | Kanal database, Web Push, email (opsional) |
| `app/Support/` | `Brand` (identitas & meta), `ErrorMessage` (pesan error Indonesia), `Money` |
| `resources/js/pages/trip.js` | State halaman trip (Alpine): tab, hari aktif, bottom sheet, aksi server, pengingat saat aplikasi terbuka |
| `resources/js/components/` | `combobox` (dropdown bisa dicari), `place-input`, `money-input`, `notifications`, `push`, store toast/konfirmasi |
| `resources/views/components/` | `x-select`, `x-place-input`, `x-money-input`, `x-icon`, `x-antispam`, `x-field-error`, `x-flash` |
| `public/sw.js` | Service worker: hanya menampilkan push & membuka URL saat notifikasi diketuk (tidak meng-cache halaman) |

## Alur halaman trip

1. `TripController@show` memuat trip (`days.activities.expenses`, `expenses`, `owner`, `members`) dan menaruh payload JSON di `<script type="application/json" id="trip-config">`.
2. `tripPage()` (Alpine) merender jadwal, budget, dan bottom sheet dari payload.
3. Setiap aksi (tambah kegiatan, centang, catat pengeluaran, atur budget) memanggil endpoint JSON. Respons selalu berisi **payload trip terbaru** (`RespondsWithTrip::tripResponse`), lalu state frontend diganti seluruhnya. Angka budget selalu sama dengan server.
4. Saat tab kembali aktif, halaman memanggil `GET /trips/{trip}/data` untuk menyegarkan data.

## Pengingat

- `remind_at` dihitung saat kegiatan disimpan atau saat tanggal/zona waktu trip berubah (`ReminderService::apply/syncTrip`).
- Scheduler menjalankan `itinerary:send-reminders` tiap menit. Kegiatan diklaim secara atomik (`reminded_at`) agar tidak terkirim ganda, lalu dikirim ke pemilik dan teman trip.
- Saat aplikasi terbuka, `trip.js` juga memasang timer lokal (24 jam ke depan) → toast + notifikasi sistem bila Web Push tidak aktif.
- Cadangan untuk iPhone: ekspor `.ics` dengan `VALARM`.

## Pencarian lokasi

`resources/js/lib/maps.js`:

- **Google Places (New)** dipakai bila `GOOGLE_MAPS_API_KEY` diisi (`AutocompleteSuggestion` + session token).
- Selain itu dipakai **Photon** (OpenStreetMap) tanpa key.
- Input selalu bisa diisi manual. Link rute memakai URL Google Maps tanpa API key.

## Konvensi kode

- Controller tipis; logika di Service; validasi di FormRequest; otorisasi di Policy.
- Route ber-nested memakai `scopeBindings()`, sehingga ID kegiatan/pengeluaran dari trip lain → 404.
- `Model::preventLazyLoading()` & `preventSilentlyDiscardingAttributes()` aktif di luar production (exception saat test, log di local).
- PHPDoc dalam Bahasa Indonesia; Pint (preset laravel), Larastan level 5, ESLint + Prettier.
- Conventional Commits (`feat:`, `fix:`, `style:`, `docs:`, `chore:`, `test:`).
