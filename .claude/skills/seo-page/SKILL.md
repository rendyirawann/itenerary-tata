---
name: seo-page
description: Menambah halaman publik/privat dengan SEO yang benar di Itenerary Tata (title, meta, canonical, OG, JSON-LD, robots, sitemap).
---

# Halaman & SEO

1. Extend `layouts.app` (privat) atau `layouts.base` (publik). Head diisi otomatis oleh `partials/seo.blade.php`.
2. Set:
   - `@section('title', 'Judul')` → `Judul | Itenerary Tata`.
   - `@section('meta_description', '...')`, maksimal 160 karakter.
   - Opsional `@section('og_image', url)` dan `@section('robots', 'noindex, nofollow')`.
3. Tepat **satu `<h1>`** per halaman; gambar punya `alt`; gambar non-kritis `loading="lazy"`.
4. Halaman privat:
   - Tambahkan pola nama route ke `config/seo.php` → `noindex_routes`.
   - Tambahkan path ke `disallow`.
5. Aplikasi ini khusus Tata, jadi saat ini **tidak ada halaman publik**: `sitemap` kosong dan `robots.txt` menolak semua. Bila nanti perlu halaman publik, tambahkan ke `config/seo.php` → `sitemap` (path, view, changefreq, priority); `robots.txt` otomatis mengizinkan perayapan di production.
6. Non-production otomatis noindex (meta + header `X-Robots-Tag`) dan `robots.txt` menolak semua.
7. JSON-LD (Organization, WebSite, WebApplication) otomatis untuk halaman yang boleh diindeks.
8. Tambahkan test di `tests/Feature/SeoTest.php` bila halaman publik baru.
