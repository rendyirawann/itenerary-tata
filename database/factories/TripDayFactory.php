<?php

namespace Database\Factories;

use App\Models\Trip;
use App\Models\TripDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripDay>
 */
class TripDayFactory extends Factory
{
    protected $model = TripDay::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'position' => 1,
            'title' => null,
        ];
    }
}
