<?php

namespace App\Http\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $expenses = $this->whenLoaded('expenses');
        $spent = $this->relationLoaded('expenses') ? (int) $this->expenses->sum('amount') : 0;

        return [
            'id' => $this->id,
            'trip_day_id' => $this->trip_day_id,
            'title' => $this->title,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'category_emoji' => $this->category->emoji(),
            'start_time' => Activity::formatTime($this->start_time),
            'end_time' => Activity::formatTime($this->end_time),
            'from' => $this->location('from'),
            'to' => $this->location('to'),
            'estimated_cost' => $this->estimated_cost,
            'spent' => $spent,
            'notes' => $this->notes,
            'is_done' => $this->is_done,
            'reminder_minutes' => $this->reminder_minutes?->value,
            'reminder_label' => $this->reminder_minutes?->label(),
            'remind_at' => $this->remind_at?->toIso8601String(),
            'expenses' => ExpenseResource::collection($expenses),
        ];
    }

    /**
     * @return array{name: string, address: string|null, lat: float|null, lng: float|null, place_id: string|null}|null
     */
    private function location(string $prefix): ?array
    {
        $name = $this->{"{$prefix}_name"};

        if ($name === null || $name === '') {
            return null;
        }

        $lat = $this->{"{$prefix}_lat"};
        $lng = $this->{"{$prefix}_lng"};

        return [
            'name' => $name,
            'address' => $this->{"{$prefix}_address"},
            'lat' => $lat !== null ? (float) $lat : null,
            'lng' => $lng !== null ? (float) $lng : null,
            'place_id' => $this->{"{$prefix}_place_id"},
        ];
    }
}
