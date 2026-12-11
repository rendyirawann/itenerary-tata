<?php

namespace App\Http\Resources;

use App\Models\Trip;
use App\Models\TripDay;
use App\Models\User;
use App\Services\Itinerary\TripService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Payload lengkap halaman trip: hari → kegiatan → pengeluaran, pengeluaran
 * umum, ringkasan budget, anggota, dan hak akses user saat ini.
 *
 * @mixin Trip
 */
class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'destination' => $this->destination,
            'cover_emoji' => $this->cover_emoji,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'timezone' => $this->timezone,
            'budget' => $this->budget,
            'notes' => $this->notes,
            'summary' => app(TripService::class)->summary($this->resource),
            'days' => $this->whenLoaded('days', fn () => $this->days->map(
                fn (TripDay $day) => (new TripDayResource($day, $this->start_date))->toArray($request)
            )->all()),
            'general_expenses' => ExpenseResource::collection(
                $this->whenLoaded('expenses', fn () => $this->expenses->whereNull('activity_id')->values())
            ),
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
            ]),
            'members' => $this->whenLoaded('members', fn () => $this->members->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'username' => $member->username,
            ])->values()->all()),
            'can' => [
                'update' => $user->can('update', $this->resource),
                'delete' => $user->can('delete', $this->resource),
                'manage_members' => $user->can('manageMembers', $this->resource),
            ],
            'urls' => [
                'show' => route('trips.show', $this->resource),
                'edit' => route('trips.edit', $this->resource),
                'calendar' => route('trips.calendar', $this->resource),
            ],
        ];
    }
}
