<?php

namespace App\Http\Requests\Itinerary;

use App\Models\Trip;

/**
 * Validasi pembuatan trip baru.
 */
class StoreTripRequest extends TripRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Trip::class) ?? false;
    }
}
