---
name: security-review
description: Checklist review keamanan perubahan di Itenerary Tata (OWASP Top 10/ASVS L2, CSP, IDOR, CSRF, rahasia).
---

# Review keamanan

Periksa setiap perubahan terhadap daftar ini (detail: `docs/SECURITY.md`).

1. **Akses (IDOR):**
   - Route bersarang memakai `scopeBindings()`.
   - Setiap aksi melewati `TripPolicy`.
   - ID dari body dicek milik trip yang sama.
   - Tambahkan test akses user lain.
2. **Injection:**
   - Tidak ada SQL mentah dari input; pakai binding atau query builder.
   - Kolom sort wajib di-whitelist.
   - `{!! !!}` hanya untuk konten statis tepercaya.
3. **CSRF:**
   - Form memakai `@csrf`.
   - AJAX lewat axios (header otomatis).
   - Form publik baru memakai `<x-antispam />` + middleware `antispam`.
4. **Rate limit:** aksi tulis di `throttle:write`; login/reset di limiter khusus.
5. **CSP:**
   - Domain baru untuk script/style/connect harus ditambahkan di `SecurityHeaders` atau `SECURITY_CSP_EXTRA_HOSTS`.
   - CDN baru wajib memakai SRI.
6. **Rahasia:**
   - Tidak ada password/key di kode, log, atau output.
   - `.env.example` tanpa nilai asli.
   - Repo publik.
7. **Error:** 5xx tidak membocorkan detail; JSON error `{status, message, errors?}`.
8. **Logging:** peristiwa keamanan ke `Log::channel('security')` tanpa data sensitif (hash identitas).
9. **Dependency:** `composer audit` dan `npm audit --omit=dev` harus bersih.
10. **Upload:** bila nanti ada upload, validasi `mimes`, ukuran, dan simpan di luar `public/` kecuali memang publik.
