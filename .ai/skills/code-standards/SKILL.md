---
name: code-standards
description: Standar kode Itenerary Tata — Pint, Larastan level 5, ESLint/Prettier, konvensi penamaan, PHPDoc Indonesia, dan Conventional Commits.
---

# Standar kode

- **PHP:** `vendor/bin/pint` (preset laravel, `concat_space: one`). Perubahan murni gaya di-commit terpisah: `style: apply pint`.
- **Analisis statis:** `vendor/bin/phpstan analyse` (Larastan level 5).
  - Kode baru tidak boleh menambah baseline.
  - Perbaiki penyebabnya, jangan menekan error.
- **JS/CSS:** `npm run lint` (ESLint 9, tanpa `console.log`; `console.warn`/`error` boleh) dan `npm run format` (Prettier, lebar 140, kutip tunggal).
- **Arsitektur:** controller tipis, FormRequest, Policy, Service, Enum (`label()`, `emoji()`, `options()`), API Resource.
- **Eloquent:**
  - `$fillable` eksplisit; kolom relasi tidak fillable.
  - Eager loading wajib, karena `preventLazyLoading` melempar exception saat test.
- **Penamaan:** model tunggal PascalCase, tabel jamak snake_case, route `trips.*`, method controller RESTful.
- **Komentar & PHPDoc:** Bahasa Indonesia, jelaskan *mengapa*, bukan *apa*.
- **Konfigurasi:** `env()` hanya di `config/*`.
- **Commit:** Conventional Commits (`feat:`, `fix:`, `docs:`, `style:`, `test:`, `chore:`, `refactor:`), satu bagian logis per commit.
