<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Beranda bukan halaman publik: aplikasi ini khusus Tata, jadi pengunjung
 * selalu diminta masuk dulu, dan yang sudah masuk dibawa ke menu pilihan.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user() !== null
            ? redirect()->route('portal')
            : redirect()->route('login');
    }
}
