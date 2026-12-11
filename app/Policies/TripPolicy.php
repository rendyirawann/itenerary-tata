<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;

/**
 * Otorisasi trip. Kegiatan, hari, dan pengeluaran ikut aturan trip-nya:
 * siapa pun yang boleh "update" trip boleh mengubah isinya.
 *
 * Catatan: Gate::before di AppServiceProvider memberi Superadmin akses penuh.
 */
class TripPolicy
{
    /** Pemilik dan anggota boleh melihat. */
    public function view(User $user, Trip $trip): bool
    {
        return $trip->isOwnedBy($user) || $trip->hasMember($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Pemilik dan anggota boleh mengedit jadwal, kegiatan, dan pengeluaran. */
    public function update(User $user, Trip $trip): bool
    {
        return $this->view($user, $trip);
    }

    /** Hanya pemilik yang boleh menghapus trip. */
    public function delete(User $user, Trip $trip): bool
    {
        return $trip->isOwnedBy($user);
    }

    /** Hanya pemilik yang boleh menambah / mengeluarkan anggota. */
    public function manageMembers(User $user, Trip $trip): bool
    {
        return $trip->isOwnedBy($user);
    }
}
