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
