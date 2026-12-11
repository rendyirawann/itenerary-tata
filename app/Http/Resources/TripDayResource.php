<?php

namespace App\Http\Resources;

use App\Models\TripDay;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin TripDay
 */
class TripDayResource extends JsonResource
{
    public function __construct(TripDay $resource, private readonly ?Carbon $tripStart = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $date = $this->resource->dateFor($this->tripStart);

        return [
            'id' => $this->id,
            'position' => $this->position,
            'title' => $this->title,
            'notes' => $this->notes,
            'date' => $date?->toDateString(),
            'date_label' => $date?->locale('id')->translatedFormat('D, j M'),
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
        ];
    }
}
