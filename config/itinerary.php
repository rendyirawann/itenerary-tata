<?php

/*
|--------------------------------------------------------------------------
| Itinerary
|--------------------------------------------------------------------------
|
| Batasan dan integrasi untuk fitur trip. Semua nilai bisa diatur lewat .env
| tanpa mengubah kode.
|
*/

return [

    // Batas wajar agar satu form tidak membuat ratusan hari sekaligus.
    'max_days' => (int) env('ITINERARY_MAX_DAYS', 60),

    // Nominal maksimum (rupiah) untuk budget, estimasi, dan pengeluaran.
    'max_amount' => (int) env('ITINERARY_MAX_AMOUNT', 999_999_999_999),

    /*
    | Zona waktu yang bisa dipilih per trip (value => label).
    */
    'timezones' => [
        'Asia/Jakarta' => 'WIB — Jawa, Sumatra, Kalimantan Barat/Tengah',
        'Asia/Makassar' => 'WITA — Bali, Lombok, NTT (Labuan Bajo), Sulawesi',
        'Asia/Jayapura' => 'WIT — Maluku, Papua',
        'Asia/Singapore' => 'Singapura / Kuala Lumpur (GMT+8)',
        'Asia/Bangkok' => 'Bangkok / Hanoi (GMT+7)',
        'Asia/Tokyo' => 'Tokyo / Seoul (GMT+9)',
        'Australia/Sydney' => 'Sydney (AEST)',
        'Europe/London' => 'London (GMT/BST)',
    ],

    /*
    | Pencarian lokasi.
    |
    | provider:
    |   - "google" : Google Maps Places (butuh GOOGLE_MAPS_API_KEY)
    |   - "photon" : Photon/OpenStreetMap, gratis tanpa key
    |   - "none"   : input manual saja
    | Kosongkan untuk otomatis: google jika key ada, selain itu photon.
    */
    'maps' => [
        'provider' => env('MAPS_PROVIDER') ?: (env('GOOGLE_MAPS_API_KEY') ? 'google' : 'photon'),
        'google_key' => env('GOOGLE_MAPS_API_KEY'),
        'photon_url' => env('PHOTON_URL', 'https://photon.komoot.io'),
        'language' => env('MAPS_LANGUAGE', 'id'),
        'region' => env('MAPS_REGION', 'ID'),
    ],

    /*
    | Pengingat kegiatan.
    |
    | Dikirim oleh `php artisan itinerary:send-reminders` (dijadwalkan tiap
    | menit). Kanal database selalu aktif; web push aktif jika VAPID_* diisi;
    | email hanya jika REMINDER_MAIL=true.
    */
    'reminders' => [
        'mail' => (bool) env('REMINDER_MAIL', false),
        // Pengingat yang terlambat lebih dari ini (menit) dilewati, mis.
        // setelah server mati lama, agar tidak membanjiri notifikasi.
        'grace_minutes' => (int) env('REMINDER_GRACE_MINUTES', 60),
    ],

    /*
    | Akun Superadmin awal untuk SuperAdminSeeder.
    |
    | Dibaca lewat config (bukan env() langsung) agar tetap terbaca setelah
    | `php artisan config:cache` di server. Password WAJIB diisi lewat .env
    | server (SEED_ADMIN_PASSWORD) — jangan pernah ditulis di repository.
    */
    'seed_admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Tata'),
        'username' => env('SEED_ADMIN_USERNAME', 'tatacantik'),
        'email' => env('SEED_ADMIN_EMAIL', 'tatacantik@gmail.com'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

];
