<?php

namespace Database\Factories;

use App\Enums\ActivityCategory;
use App\Models\Activity;
use App\Models\TripDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_day_id' => TripDay::factory(),
            'trip_id' => fn (array $attributes) => TripDay::query()->findOrFail($attributes['trip_day_id'])->trip_id,
            'title' => fake()->words(3, true),
            'category' => ActivityCategory::Sightseeing,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'estimated_cost' => 50_000,
            'position' => 1,
        ];
    }
}
