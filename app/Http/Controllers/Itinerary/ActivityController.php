<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Itinerary\Concerns\RespondsWithTrip;
use App\Http\Requests\Itinerary\StoreActivityRequest;
use App\Http\Requests\Itinerary\ToggleActivityRequest;
use App\Http\Requests\Itinerary\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Trip;
use App\Services\Itinerary\ActivityService;
use Illuminate\Http\JsonResponse;

/**
 * Breakdown kegiatan per hari (JSON).
 */
class ActivityController extends Controller
{
    use RespondsWithTrip;

    public function __construct(private readonly ActivityService $activities) {}

    public function store(StoreActivityRequest $request, Trip $trip): JsonResponse
    {
        $activity = $this->activities->create($trip, $request->activityData());

        return $this->tripResponse($trip, 'Kegiatan ditambahkan.', 201, ['activity_id' => $activity->id]);
    }

    public function update(UpdateActivityRequest $request, Trip $trip, Activity $activity): JsonResponse
    {
        $this->activities->update($activity, $request->activityData());

        return $this->tripResponse($trip, 'Kegiatan diperbarui.');
    }

    public function toggle(ToggleActivityRequest $request, Trip $trip, Activity $activity): JsonResponse
    {
        $done = $request->boolean('is_done');
        $this->activities->setDone($activity, $done);

        return $this->tripResponse($trip, $done ? 'Yeay, kegiatan selesai! ✨' : 'Tanda selesai dibatalkan.');
    }

    public function destroy(Trip $trip, Activity $activity): JsonResponse
    {
        $this->authorize('update', $trip);

        $this->activities->delete($activity);

        return $this->tripResponse($trip, 'Kegiatan dihapus.');
    }
}
