<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Controller dasar. AuthorizesRequests menyediakan $this->authorize()
 * untuk memeriksa Policy (mis. TripPolicy) di setiap aksi.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
