<?php

namespace App\Services\Itinerary;

use App\Models\Trip;
use App\Models\TripDay;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis trip: membuat trip beserta hari-harinya, mengubah tanggal,
 * mengelola hari, dan menghitung ringkasan budget.
 */
class TripService
{
    public function __construct(private readonly ReminderService $reminders) {}

    /**
     * Buat trip baru dan siapkan Day 1..N sesuai rentang tanggal.
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari StoreTripRequest
     */
    public function create(User $owner, array $data): Trip
    {
        return DB::transaction(function () use ($owner, $data): Trip {
            /** @var Trip $trip */
            $trip = $owner->trips()->create($data);

            $this->ensureDays($trip, $trip->dateSpanInDays() ?? 1);

            return $trip;
        });
    }

    /**
     * Perbarui trip. Hari ditambah otomatis bila rentang tanggal bertambah,
     * tetapi tidak pernah dihapus otomatis agar kegiatan tidak hilang.
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari UpdateTripRequest
     */
    public function update(Trip $trip, array $data): Trip
    {
        return DB::transaction(function () use ($trip, $data): Trip {
            $trip->fill($data);
            $scheduleChanged = $trip->isDirty(['start_date', 'timezone']);
            $trip->save();

            $this->ensureDays($trip, $trip->dateSpanInDays() ?? 1);

            if ($scheduleChanged) {
                $this->reminders->syncTrip($trip->fresh() ?? $trip);
            }

            return $trip;
        });
    }

    public function delete(Trip $trip): void
    {
        $trip->delete();
    }

    /** Tambah satu hari di akhir trip; tanggal pulang ikut maju sehari. */
    public function addDay(Trip $trip, ?string $title = null): TripDay
    {
        return DB::transaction(function () use ($trip, $title): TripDay {
            $position = (int) $trip->days()->max('position') + 1;

            /** @var TripDay $day */
            $day = $trip->days()->create(['position' => $position, 'title' => $title]);

            $this->syncEndDate($trip);

            return $day;
        });
    }

    /**
     * Hapus satu hari beserta kegiatannya, lalu rapikan nomor hari.
     */
    public function deleteDay(TripDay $day): void
    {
        DB::transaction(function () use ($day): void {
            $trip = $day->loadMissing('trip')->trip;
            $day->delete();

            $trip->days()->get()->each(function (TripDay $remaining, int $index): void {
                if ($remaining->position !== $index + 1) {
                    $remaining->update(['position' => $index + 1]);
                }
            });

            // Tanggal pulang dipendekkan supaya hari yang dihapus tidak dibuat
            // ulang oleh ensureDays() saat trip diubah lagi.
            $this->syncEndDate($trip);

            // Nomor hari bergeser, jadi tanggal (dan pengingat) ikut bergeser.
            $this->reminders->syncTrip($trip->fresh() ?? $trip);
        });
    }

    /**
     * Ringkasan budget trip.
     *
     * @return array{budget: int, estimated: int, spent: int, remaining: int, remaining_after_plan: int, activities_total: int, activities_done: int}
     */
    public function summary(Trip $trip): array
    {
        $estimated = (int) $trip->activities()->sum('estimated_cost');
        $spent = (int) $trip->expenses()->sum('amount');
        $total = $trip->activities()->count();
        $done = $trip->activities()->where('is_done', true)->count();

        return [
            'budget' => $trip->budget,
            'estimated' => $estimated,
            'spent' => $spent,
            'remaining' => $trip->budget - $spent,
            'remaining_after_plan' => $trip->budget - $estimated,
            'activities_total' => $total,
            'activities_done' => $done,
        ];
    }

    /** Pastikan trip punya minimal $count hari (dibatasi max_days). */
    /**
     * Samakan tanggal pulang dengan jumlah hari (tanggal Day N = berangkat + N - 1),
     * supaya rentang tanggal di header selalu cocok dengan daftar hari.
     */
    private function syncEndDate(Trip $trip): void
    {
        if ($trip->start_date === null) {
            return;
        }

        $count = max(1, $trip->days()->count());
        $trip->update(['end_date' => $trip->start_date->copy()->addDays($count - 1)]);
    }

    private function ensureDays(Trip $trip, int $count): void
    {
        $count = max(1, min($count, (int) config('itinerary.max_days', 60)));
        $existing = $trip->days()->count();

        for ($position = $existing + 1; $position <= $count; $position++) {
            $trip->days()->create(['position' => $position]);
        }
    }
}
