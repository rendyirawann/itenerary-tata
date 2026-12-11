<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu pilihan setelah login, ala layar profil Netflix: masuk ke Trip,
 * Panel Admin, atau langsung membuat trip baru. User tanpa akses panel
 * admin tidak punya pilihan, jadi langsung dibawa ke daftar trip.
 */
class PortalController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasRole(['Superadmin', 'superadmin'])) {
            return redirect()->route('trips.index');
        }

        return view('app.portal', [
            'user' => $user,
            'tripCount' => Trip::query()->accessibleBy($user)->count(),
        ]);
    }
}
