<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Itinerary\Concerns\RespondsWithTrip;
use App\Http\Requests\Itinerary\StoreTripMemberRequest;
use App\Models\Trip;
use App\Models\User;
use App\Services\Itinerary\TripMemberService;
use Illuminate\Http\JsonResponse;

/**
 * Berbagi trip ke pengguna lain agar bisa ikut mengedit (JSON).
 */
class TripMemberController extends Controller
{
    use RespondsWithTrip;

    public function __construct(private readonly TripMemberService $members) {}

    public function store(StoreTripMemberRequest $request, Trip $trip): JsonResponse
    {
        $user = $this->members->add($trip, (string) $request->validated('identifier'));

        return $this->tripResponse($trip, "{$user->name} sekarang ikut di trip ini. 💞", 201);
    }

    public function destroy(Trip $trip, User $member): JsonResponse
    {
        $this->authorize('manageMembers', $trip);

        $this->members->remove($trip, $member);

        return $this->tripResponse($trip, "{$member->name} dikeluarkan dari trip.");
    }
}
