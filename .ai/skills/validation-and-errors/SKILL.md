---
name: validation-and-errors
description: Pola validasi FormRequest berbahasa Indonesia dan penanganan error web/JSON (422, 419, 429, 4xx/5xx) di Itenerary Tata.
---

# Validasi & error

- **Validasi:** FormRequest + `attributes()` berbahasa Indonesia. Pesan umum ada di `lang/id/validation.php`; pesan khusus di `messages()`.
- **Normalisasi input:**
  - `Concerns\NormalizesInput` mengubah "Rp 1.750.000" → 1750000 dan string kosong → null.
  - Email & username di-lowercase di `prepareForValidation()`.
- **Web (form biasa):**
  - Error validasi kembali ke form dengan `old()`.
  - Tampilkan memakai `<x-field-error name="..."/>` dan kelas `is-invalid`.
- **AJAX (halaman trip):**
  - 422 → `{status:'error', message, errors}`.
  - `fieldErrors(error)` di `bootstrap.js` mengisi `this.errors`; template memakai `error('field')`.
- **419:**
  - AJAX memicu event `session-expired` → modal “Muat ulang”.
  - Token disegarkan otomatis via `GET /session/token`.
- **429:** sertakan `Retry-After`. Login menampilkan hitung mundur dari error `seconds`.
- **Halaman error:**
  - `resources/views/errors/{kode}.blade.php` → `@include('errors.layout', ['code' => ...])`.
  - Mandiri: CSS inline, tanpa `@vite`, DB, atau auth.
  - 4xx menampilkan pesan `abort()`; 5xx selalu pesan umum. Teks default di `App\Support\ErrorMessage`.
- **JSON di `bootstrap/app.php` (`withExceptions`):** semua error berformat `{status, message, errors?}`.
