<?php

namespace App\Http\Controllers\Itinerary\Concerns;

use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;

/**
 * Setiap perubahan di halaman trip mengembalikan payload trip terbaru,
 * sehingga frontend cukup mengganti state tanpa menghitung ulang sendiri.
 */
trait RespondsWithTrip
{
    protected function loadTrip(Trip $trip): Trip
    {
        return $trip->load([
            'days.activities.expenses',
            'expenses',
            'owner',
            'members',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra  data tambahan, mis. id record baru
     */
    protected function tripResponse(Trip $trip, string $message, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            ...$extra,
            'trip' => (new TripResource($this->loadTrip($trip->refresh())))->resolve(request()),
        ], $status);
    }
}
