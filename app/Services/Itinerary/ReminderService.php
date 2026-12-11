<?php

namespace App\Services\Itinerary;

use App\Models\Activity;
use App\Models\Trip;
use App\Models\TripDay;
use App\Notifications\ActivityReminderNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung dan mengirim pengingat kegiatan.
 *
 * remind_at disimpan dalam zona waktu aplikasi, tetapi dihitung dari jam
 * setempat trip (mis. 09:00 WITA di Bajo), sehingga pengingat tetap tepat
 * walau server memakai WIB.
 */
class ReminderService
{
    /**
     * Hitung waktu pengingat; null bila tanggal/jam/pengingat belum lengkap.
     */
    public function remindAtFor(Activity $activity, Trip $trip, TripDay $day): ?Carbon
    {
        if ($activity->reminder_minutes === null || $activity->start_time === null || $trip->start_date === null) {
            return null;
        }

        $date = $day->dateFor($trip->start_date);

        if ($date === null) {
            return null;
        }

        return Carbon::parse($date->toDateString() . ' ' . Activity::formatTime($activity->start_time), $trip->timezone)
            ->subMinutes($activity->reminder_minutes->value)
            ->setTimezone((string) config('app.timezone'));
    }

    /**
     * Isi ulang remind_at satu kegiatan (tanpa menyimpan).
     *
     * Bila waktunya berubah, tanda "sudah diingatkan" direset agar pengingat
     * baru tetap terkirim.
     */
    public function apply(Activity $activity, Trip $trip, TripDay $day): void
    {
        $remindAt = $this->remindAtFor($activity, $trip, $day);
        $changed = $remindAt?->toDateTimeString() !== $activity->remind_at?->toDateTimeString();

        $activity->remind_at = $remindAt;

        if ($changed) {
            $activity->reminded_at = null;
        }
    }

    /**
     * Hitung ulang semua pengingat satu trip, mis. setelah tanggal mulai,
     * zona waktu, atau urutan hari berubah.
     */
    public function syncTrip(Trip $trip): void
    {
        $trip->loadMissing('days');

        foreach ($trip->days as $day) {
            foreach ($day->activities()->get() as $activity) {
                $this->apply($activity, $trip, $day);
                $activity->save();
            }
        }
    }

    /**
     * Kirim semua pengingat yang jatuh tempo.
     *
     * @return int jumlah kegiatan yang diingatkan
     */
    public function sendDue(?Carbon $now = null): int
    {
        $now ??= now();
        $sent = 0;

        Activity::query()
            ->dueForReminder($now, (int) config('itinerary.reminders.grace_minutes', 60))
            ->with(['trip.owner', 'trip.members', 'day'])
            ->chunkById(100, function (Collection $activities) use (&$sent, $now): void {
                foreach ($activities as $activity) {
                    /** @var Activity $activity */
                    // Klaim atomik: jika dua proses berjalan bersamaan,
                    // hanya satu yang berhasil menandai dan mengirim.
                    $claimed = Activity::query()
                        ->whereKey($activity->getKey())
                        ->whereNull('reminded_at')
                        ->update(['reminded_at' => $now]);

                    if ($claimed === 0) {
                        continue;
                    }

                    $recipients = $activity->trip->members->concat([$activity->trip->owner])->unique('id');

                    foreach ($recipients as $user) {
                        $user->notify(new ActivityReminderNotification($activity));
                    }

                    $sent++;
                }
            });

        return $sent;
    }
}
