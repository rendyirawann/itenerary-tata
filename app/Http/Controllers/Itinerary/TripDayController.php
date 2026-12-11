<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Itinerary\Concerns\RespondsWithTrip;
use App\Http\Requests\Itinerary\TripDayRequest;
use App\Models\Trip;
use App\Models\TripDay;
use App\Services\Itinerary\TripService;
use Illuminate\Http\JsonResponse;

/**
 * Tambah, ubah judul, dan hapus hari di dalam trip (JSON).
 */
class TripDayController extends Controller
{
    use RespondsWithTrip;

    public function __construct(private readonly TripService $trips) {}

    public function store(TripDayRequest $request, Trip $trip): JsonResponse
    {
        $day = $this->trips->addDay($trip, $request->validated('title'));

        return $this->tripResponse($trip, "Day {$day->position} ditambahkan.", 201, ['day_id' => $day->id]);
    }

    public function update(TripDayRequest $request, Trip $trip, TripDay $day): JsonResponse
    {
        $day->update($request->validated());

        return $this->tripResponse($trip, "Day {$day->position} diperbarui.");
    }

    public function destroy(Trip $trip, TripDay $day): JsonResponse
    {
        $this->authorize('update', $trip);

        $position = $day->position;
        $this->trips->deleteDay($day);

        return $this->tripResponse($trip, "Day {$position} dihapus.");
    }
}
