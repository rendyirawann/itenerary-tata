---
name: ui-and-branding
description: Membuat atau mengubah tampilan Itenerary Tata — tema pink-putih dengan hati, mobile-first, ramah Safari, memakai komponen Blade/Alpine yang ada.
---

# UI & branding

- **Warna:**
  - Token `brand-50..950` di `resources/css/app.css`; utama `brand-600` (#DB2777).
  - Teks `ink`, sekunder `muted`. Latar `bg-hearts`.
  - Dominan putih dengan aksen pink yang cukup terasa.
- **Komponen CSS:** `.card`, `.btn-primary`, `.btn-soft`, `.btn-ghost`, `.btn-danger`, `.btn-icon`, `.input`, `.label`, `.chip`, `.eyebrow`, `.progress`, `.sheet`, `.sheet-backdrop`.
- **Blade:**
  - Layout `layouts.app` (header + navigasi bawah), `layouts.auth`, `layouts.base`.
  - Komponen `x-select` (semua dropdown, bisa dicari), `x-place-input`, `x-money-input`, `x-icon name="..."`, `x-heart`, `x-field-error`.
- **Alpine:** store `$store.toast`, `$store.confirm.ask({...})`, directive `x-confirm` untuk form hapus. Data komponen didaftarkan di `resources/js/app.js`.
- **Mobile/Safari:**
  - Target sentuh ≥ 44px.
  - Input 16px.
  - Bottom sheet untuk form.
  - `safe-area-inset`, `dvh` + fallback `vh`.
  - `min-w-0` pada item grid/flex yang berisi teks panjang.
  - Uji di lebar 390px.
- **Logo & ikon:**
  - `public/images/brand/logo*.svg`, favicon set & `site.webmanifest` di `public/`.
  - URL lewat `$brand[...]` (`App\Support\Brand`) yang menambah `?v=filemtime`.
- **Admin Metronic:** warna ditimpa di `public/assets/css/app-pink.css`.
- Selalu `npm run build`, lalu cek di browser bahwa console bersih dan tidak ada pelanggaran CSP.
