<?php

namespace App\Services\Itinerary;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Berbagi trip ke pengguna lain (mis. pasangan) agar bisa ikut mengedit.
 */
class TripMemberService
{
    /**
     * Tambahkan anggota berdasarkan email atau username.
     *
     * @throws ValidationException bila user tidak ditemukan atau sudah anggota
     */
    public function add(Trip $trip, string $identifier): User
    {
        $identifier = trim($identifier);

        $user = User::query()
            ->where('email', mb_strtolower($identifier))
            ->orWhere('username', $identifier)
            ->first();

        // Pesan sama untuk "tidak ada" dan "pemilik" agar tidak bisa dipakai
        // menebak akun yang terdaftar.
        if ($user === null || $trip->isOwnedBy($user)) {
            throw ValidationException::withMessages([
                'identifier' => 'Pengguna tidak ditemukan atau tidak bisa ditambahkan.',
            ]);
        }

        if ($trip->hasMember($user)) {
            throw ValidationException::withMessages([
                'identifier' => 'Pengguna ini sudah ikut di trip.',
            ]);
        }

        $trip->members()->attach($user->getKey());

        Log::channel('security')->info('Trip dibagikan', [
            'trip_id' => $trip->getKey(),
            'member_id' => $user->getKey(),
            'by' => auth()->id(),
        ]);

        return $user;
    }

    public function remove(Trip $trip, User $member): void
    {
        $trip->members()->detach($member->getKey());

        Log::channel('security')->info('Anggota trip dikeluarkan', [
            'trip_id' => $trip->getKey(),
            'member_id' => $member->getKey(),
            'by' => auth()->id(),
        ]);
    }
}
