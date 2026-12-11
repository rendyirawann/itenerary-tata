---
name: laravel-feature
description: Menambah atau mengubah fitur Laravel di Itenerary Tata (trip, hari, kegiatan, pengeluaran, pengingat) mengikuti pola controller tipis, FormRequest, Policy, Service, dan Resource.
---

# Menambah fitur

1. **Rute** di `routes/web.php`.
   - Halaman di grup `auth` + `forbid-banned-user`.
   - Aksi tulis di grup `throttle:write`; route bersarang di dalam `Route::scopeBindings()`.
   - Beri nama dengan pola `trips.<resource>.<aksi>`.
2. **Validasi:** buat FormRequest di `app/Http/Requests/Itinerary`.
   - Pakai trait `Concerns\NormalizesInput` untuk angka rupiah & string kosong.
   - ID relasi dari body divalidasi `Rule::exists(...)->where('trip_id', $trip->getKey())`.
   - Isi `attributes()` dengan nama field berbahasa Indonesia.
3. **Otorisasi:** `authorize()` di FormRequest atau `$this->authorize()` di controller memakai `TripPolicy` (`view`, `update`, `delete`, `manageMembers`).
4. **Logika:** taruh di Service `app/Services/Itinerary/*`, bungkus perubahan multi-tabel dengan `DB::transaction`. Kolom relasi diisi via `associate()`, bukan mass assignment.
5. **Respons JSON** halaman trip: `return $this->tripResponse($trip, 'Pesan Indonesia', 201, ['id_baru' => ...]);`.
6. **Frontend:**
   - Tambah method di `resources/js/pages/trip.js` yang memanggil `this.send(method, url, data)`.
   - Tambah template URL di `show.blade.php` (`'__ID__'`).
   - UI di bottom sheet `<template x-if="sheet === '...'">`.
7. **Pengingat:** bila jam/tanggal berubah, panggil `ReminderService::apply()` atau `syncTrip()`.
8. **Test** di `tests/Feature`: jalur sukses, validasi 422, dan akses user lain (403/404).
9. Jalankan `php artisan test`, `vendor/bin/pint`, `vendor/bin/phpstan analyse`, `npm run build`.
