<?php

namespace App\Http\Controllers\Backend\MyProfile\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman "akun saya" di panel admin memakai {id} di URL demi kompatibilitas
 * JS lama. Trait ini memastikan {id} itu milik user yang sedang login, supaya
 * user tidak bisa membaca atau mengubah akun orang lain (IDOR). Mengelola user
 * lain tetap lewat menu Manajemen User yang dibatasi izin.
 */
trait ResolvesOwnAccount
{
    protected function ownAccount(int|string $id): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && (string) $user->getKey() === (string) $id, 403);

        return $user;
    }

    /** Detail exception hanya untuk mode debug; di produksi cukup dicatat ke log. */
    protected function debugMessage(\Throwable $e): ?string
    {
        report($e);

        return config('app.debug') ? $e->getMessage() : null;
    }
}
