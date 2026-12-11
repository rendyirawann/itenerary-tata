<?php

namespace App\Services\Itinerary;

use App\Models\Activity;
use App\Models\Trip;
use App\Models\TripDay;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis kegiatan: simpan, pindah hari, centang selesai, dan
 * menjaga pengingat tetap sinkron dengan jam kegiatan.
 */
class ActivityService
{
    public function __construct(private readonly ReminderService $reminders) {}

    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari StoreActivityRequest
     */
    public function create(Trip $trip, array $data): Activity
    {
        return DB::transaction(function () use ($trip, $data): Activity {
            /** @var TripDay $day */
            $day = $trip->days()->whereKey($data['trip_day_id'])->firstOrFail();

            // trip_day_id sengaja tidak fillable: relasi diisi lewat associate()
            // setelah dipastikan hari tersebut milik trip ini.
            $activity = new Activity(Arr::except($data, ['trip_day_id']));
            $activity->trip()->associate($trip);
            $activity->day()->associate($day);
            $activity->position = (int) $day->activities()->max('position') + 1;

            $this->reminders->apply($activity, $trip, $day);
            $activity->save();

            return $activity;
        });
    }

    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari UpdateActivityRequest
     */
    public function update(Activity $activity, array $data): Activity
    {
        return DB::transaction(function () use ($activity, $data): Activity {
            $activity->loadMissing(['trip', 'day']);
            $trip = $activity->trip;
            $activity->fill(Arr::except($data, ['trip_day_id']));

            if (isset($data['trip_day_id']) && $data['trip_day_id'] !== $activity->trip_day_id) {
                /** @var TripDay $day */
                $day = $trip->days()->whereKey($data['trip_day_id'])->firstOrFail();
                $activity->day()->associate($day);
                $activity->position = (int) $day->activities()->max('position') + 1;
            }

            $this->reminders->apply($activity, $trip, $activity->day);
            $activity->save();

            return $activity;
        });
    }

    /** Tandai selesai / belum selesai. */
    public function setDone(Activity $activity, bool $done): Activity
    {
        $activity->is_done = $done;
        $activity->done_at = $done ? now() : null;
        $activity->save();

        return $activity;
    }

    public function delete(Activity $activity): void
    {
        $activity->delete();
    }
}
