# Itenerary Tata — panduan untuk agent

Planner trip pribadi (untuk Tata) berbasis Laravel 12. Pengguna utama membuka aplikasi dari **Safari iPhone**, jadi setiap perubahan UI harus nyaman di layar HP dan tidak memicu error CSP/console.

## Ringkasan produk

- **Khusus Tata, semua halaman wajib login.** Alur: `/` → `/admin/login` → `/menu`.
  - `/menu` adalah pilihan ala profil Netflix: Trip Saya, Panel Admin, atau Trip Baru (`PortalController`). Non-admin langsung ke `/trips`.
  - Tidak ada halaman publik. `robots.txt` menolak semua, `sitemap.xml` kosong.
- Trip → hari (Day 1, Day 2, … dibuat otomatis dari tanggal) → kegiatan tanpa batas.
- Kegiatan punya jam mulai/selesai, lokasi dari → ke (Google Places / Photon / manual), kategori, estimasi biaya, catatan, centang selesai, dan pengingat.
- Pengeluaran banyak per kegiatan atau umum; budget per trip; ringkasan dihitung di server (`TripService::summary`).
- Pengingat: scheduler `itinerary:send-reminders` (tiap menit), Web Push, lonceng, email opsional, ekspor `.ics`.
- Panel admin Metronic lama di `/admin/*` tetap dipakai Superadmin. Jangan hapus fitur/route-nya.

## Stack & perintah

| Tujuan | Perintah |
|---|---|
| Server lokal | `php artisan serve --port=8881` (PHP 8.4 XAMPP, PostgreSQL port 5433) |
| Aset | `npm run dev` / `npm run build` (Vite 7, Tailwind v4, Alpine 3) |
| Test | `php artisan test` (SQLite in-memory) |
| Gaya PHP | `vendor/bin/pint` (commit terpisah: `style: apply pint`) |
| Analisis statis | `vendor/bin/phpstan analyse` (Larastan level 5, baseline untuk kode lama) |
| JS/CSS | `npm run lint`, `npm run format` |
| Audit | `composer audit`, `npm audit --omit=dev` |
| Seeder | `php artisan db:seed`: hanya data master (role & permission) + akun Superadmin dari `SEED_ADMIN_*`. **Tanpa data dummy.** |

`php artisan tinker` menampilkan prompt “Trust project?”. Jawab `y` (`echo y | php artisan tinker ...`) atau hindari tinker.

## Arsitektur (lihat docs/ARCHITECTURE.md)

- Controller tipis di `app/Http/Controllers/Itinerary`; validasi di `app/Http/Requests/Itinerary`; logika di `app/Services/Itinerary`; otorisasi di `app/Policies/TripPolicy.php`.
- Setiap endpoint JSON halaman trip mengembalikan payload trip lengkap via `RespondsWithTrip::tripResponse()`. Frontend mengganti seluruh state dan tidak menghitung ulang angka.
- Route bersarang memakai `scopeBindings()`. ID yang dikirim di body (`trip_day_id`, `activity_id`) divalidasi `Rule::exists(...)->where('trip_id', ...)`.
- Kolom relasi (mis. `trip_day_id`) **tidak** fillable. Isi lewat `associate()` setelah dicek kepemilikannya.
- Uang = integer rupiah. Tanggal hari = `start_date + position - 1` (tidak disimpan). `remind_at` dihitung di zona waktu trip lalu disimpan di zona aplikasi.
- Frontend: `resources/js/pages/trip.js` (Alpine `tripPage`), komponen di `resources/js/components`, Blade component di `resources/views/components` (`x-select`, `x-place-input`, `x-money-input`, `x-icon`, `x-antispam`).

## Aturan wajib

1. **Semua dropdown** memakai `<x-select>` (combobox yang bisa dicari). Jangan pakai `<select>` biasa.
2. **Bahasa Indonesia** untuk teks UI, pesan validasi, PHPDoc, dan komentar. Gaya santai (“kamu”), bukan “Anda”.
3. **Safari/iOS:**
   - Input minimal 16px.
   - Pakai `dvh` dengan fallback `vh`, dan perhatikan `env(safe-area-inset-*)`.
   - Jangan pakai `x-collapse` (plugin tidak terpasang) atau API yang belum ada di Safari 16.4.
   - Grid/fieldset perlu `min-w-0`/`grid-cols-1` agar tidak menggeser halaman ke samping.
4. **CSP:**
   - Jangan menambah skrip/style dari domain baru tanpa memperbarui `SecurityHeaders` atau `SECURITY_CSP_EXTRA_HOSTS`.
   - Jangan pakai host IPv6 literal di CSP.
   - Vite dev berjalan di `127.0.0.1`.
5. **Rahasia:**
   - Jangan tampilkan atau commit isi `.env`, `APP_KEY`, password, atau kunci VAPID/Maps.
   - Password akun Tata hanya ada di `.env` (`SEED_ADMIN_PASSWORD`).
   - Repo GitHub bersifat **publik**.
6. **env()** hanya dipakai di file `config/*`. Kode aplikasi membaca `config()`, supaya tetap jalan setelah `config:cache`.
7. Error: halaman `resources/views/errors/*` harus mandiri (CSS inline, tanpa `@vite`/DB/auth). Pesan ada di `App\Support\ErrorMessage`. JSON error berbentuk `{status, message, errors?}`.
8. Form publik baru wajib memakai `@csrf` + `<x-antispam />` dan middleware `antispam` + throttle.
9. Halaman baru: set `@section('title')` dan `@section('meta_description')`. Halaman privat otomatis noindex lewat `config/seo.php` (`noindex_routes`).
10. Jangan memasang skill/plugin dari sumber lain tanpa persetujuan pemilik repo.

## Konvensi kode

- Enum di `app/Enums` dengan `label()`/`emoji()`/`options()` untuk dipakai di UI.
- Resource JSON di `app/Http/Resources`. Hindari N+1: `preventLazyLoading` melempar exception saat test.
- Nama route: `trips.*`, `trips.activities.*`, `trips.expenses.*`, `trips.days.*`, `trips.members.*`.
- Test baru di `tests/Feature`, memakai `RefreshDatabase` dan factory (`TripFactory`, `TripDayFactory`, `ActivityFactory`, `ExpenseFactory`).
- Conventional Commits: `feat:`, `fix:`, `docs:`, `style:`, `test:`, `chore:`, `refactor:`.

## Dokumentasi

- `docs/DEPLOYMENT.md`: deploy ke server (migrate, seeder akun Tata, cron, HTTPS, VAPID, Google Maps).
- `docs/DATABASE.md`: ERD Mermaid.
- `docs/SECURITY.md`: kontrol keamanan.
- `docs/CHANGELOG.md`: perbarui setiap rilis.

## Skill proyek

Ada di `.ai/skills/` dan disinkronkan Boost ke `.claude/skills/`:

- `laravel-feature`
- `code-standards`
- `security-review`
- `validation-and-errors`
- `ui-and-branding`
- `seo-page`
- `testing`
- `deployment`
- `project-setup`

===

<laravel-boost-guidelines>
=== .ai/itenerary-tata rules ===

# Itenerary Tata — aturan proyek

- Aplikasi planner trip berbahasa Indonesia; pengguna utama memakai Safari iPhone.
- Controller tipis → FormRequest → Policy (`TripPolicy`) → Service (`app/Services/Itinerary`) → Resource JSON.
- Endpoint halaman trip mengembalikan payload trip lengkap via `RespondsWithTrip::tripResponse()`.
- Semua dropdown memakai `<x-select>`; input uang memakai `<x-money-input>`; lokasi memakai `<x-place-input>`.
- Uang disimpan sebagai integer rupiah; pengingat dihitung di zona waktu trip.
- `env()` hanya di `config/*`; jangan commit `.env` atau secret (repo publik).
- Halaman error mandiri tanpa `@vite`; pesan dari `App\Support\ErrorMessage`.
- Form publik: `@csrf` + `<x-antispam />` + middleware `antispam` dan throttle.
- Jalankan `php artisan test`, `vendor/bin/pint`, `vendor/bin/phpstan analyse`, `npm run lint` sebelum commit.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== laravel-octane/core rules ===

# Laravel Octane

This application uses Laravel Octane, a long-running PHP server. The application bootstraps once and handles many requests within the same process.

- Never store request-specific state in singletons or static properties, because it can leak across requests.
- Use `config('octane.server')` to detect the active driver (`swoole`, `roadrunner`, or `frankenphp`).
- Prefer scoped bindings (`$this->app->scoped()`) over singletons for per-request services.

When working on Octane-specific features (concurrency, shared tables, memory, driver configuration, testing), invoke `octane-development` for detailed rules.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
