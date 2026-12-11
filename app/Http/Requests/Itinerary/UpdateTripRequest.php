<?php

namespace App\Http\Requests\Itinerary;

/**
 * Validasi perubahan trip (pemilik atau anggota).
 */
class UpdateTripRequest extends TripRequest
{
    public function authorize(): bool
    {
        $trip = $this->trip();

        return $trip !== null && ($this->user()?->can('update', $trip) ?? false);
    }
}
