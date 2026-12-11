<?php

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
|
| Dibaca oleh resources/views/partials/seo.blade.php. Setiap halaman bisa
| menimpa lewat @section('title'), @section('meta_description'),
| @section('og_image'), dan @section('robots').
|
*/

return [

    'name' => env('APP_NAME', 'Itenerary Tata'),

    // Dipakai di <title> beranda: "Itenerary Tata — <tagline>".
    'tagline' => env('SEO_TAGLINE', 'Planner Trip Penuh Cinta'),

    'description' => env('APP_DESCRIPTION', 'Planner trip pribadi untuk menyusun jadwal harian, lokasi, budget, dan pengeluaran perjalanan, lengkap dengan checklist dan pengingat.'),

    'keywords' => env('SEO_KEYWORDS', 'itinerary, planner perjalanan, jadwal trip, budget liburan, catatan pengeluaran, travel planner, rencana liburan, checklist perjalanan'),

    'author' => env('SEO_AUTHOR', 'Rendy Irawan'),

    // Path relatif public/ atau URL absolut.
    'og_image' => env('SEO_OG_IMAGE', 'og-image.png'),

    'twitter' => env('SEO_TWITTER_HANDLE'),

    'theme_color' => env('SEO_THEME_COLOR', '#DB2777'),

    'locale' => 'id_ID',

    // Parameter tracking yang dibuang dari URL canonical.
    'strip_query' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'ref'],

    // Path yang tidak boleh dirayapi (robots.txt).
    'disallow' => [
        '/admin',
        '/trips',
        '/account',
        '/notifications',
        '/push-subscriptions',
        '/menu',
        '/api',
    ],

    // Halaman publik untuk sitemap.xml. Kosong karena aplikasi ini khusus Tata
    // (semua halaman perlu login); robots.txt lalu menolak seluruh situs.
    // Contoh isi: ['path' => '/', 'view' => 'home', 'changefreq' => 'monthly', 'priority' => '1.0'].
    'sitemap' => [],

    // Route (pola nama) yang selalu noindex, nofollow.
    'noindex_routes' => [
        'home', 'portal', 'login', 'register', 'password.*', 'verification.*', 'social.*',
        'trips.*', 'account.*', 'notifications.*', 'push.*',
        'dashboard', 'users.*', 'roles.*', 'settings.*', 'log-activity.*',
        'my-profile.*', 'my-security.*', 'account.index', 'avatar-edit',
        'my-activity.*', 'my-login-session.*',
    ],

];
