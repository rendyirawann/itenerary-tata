<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Beranda publik: penjelasan singkat aplikasi + tombol masuk.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home');
    }
}
