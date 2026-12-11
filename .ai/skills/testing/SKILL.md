---
name: testing
description: Menulis dan menjalankan test Itenerary Tata (PHPUnit feature test, SQLite in-memory, factory domain trip).
---

# Testing

- Jalankan: `php artisan test` (atau `--filter=TripTest`). Database SQLite `:memory:` (lihat `phpunit.xml`).
- Pakai `RefreshDatabase`.
- **Factory:**
  - `User::factory()`, `TripFactory`, `TripDayFactory`.
  - `ActivityFactory`: `trip_id` diambil dari hari.
  - `ExpenseFactory`.
  - Untuk trip lengkap dengan hari: `app(TripService::class)->create($user, [...])`.
- Endpoint trip mengembalikan JSON: `postJson/patchJson/deleteJson` + `assertJsonPath('trip.summary.spent', ...)`.
- **Wajib diuji untuk fitur baru:**
  - jalur sukses;
  - validasi 422 (`assertJsonValidationErrors`);
  - user lain 403;
  - record dari trip lain 404;
  - tamu diarahkan ke `/admin/login` (atau 401 untuk JSON).
- **Form publik:**
  - Kirim `_ts` = `encrypt(now()->subSeconds(10)->getTimestamp())` agar lolos jebakan waktu.
  - Honeypot `website` dikosongkan.
- **Waktu/pengingat:** `travelTo(...)` + `Notification::fake()`.
- Route sementara untuk menguji halaman error didaftarkan di `setUp()` test (lihat `ErrorPagesTest`).
- Lazy loading & atribut yang dibuang melempar exception saat test. Perbaiki dengan eager load atau `associate()`.
