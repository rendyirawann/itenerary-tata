<?php

namespace App\Services\Itinerary;

use App\Models\Activity;
use App\Models\Trip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Ekspor jadwal trip ke file kalender (.ics, RFC 5545).
 *
 * Kalender bawaan iPhone/Android menyimpan alarm di perangkat, sehingga
 * pengingat tetap berbunyi walau aplikasi web tidak dibuka sama sekali —
 * cadangan paling andal untuk Safari/iOS.
 */
class CalendarExportService
{
    public function build(Trip $trip): string
    {
        $trip->loadMissing('days.activities');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//' . $this->escape((string) config('app.name')) . '//Itinerary//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escape($trip->title),
            'X-WR-TIMEZONE:' . $trip->timezone,
        ];

        foreach ($trip->days as $day) {
            $date = $day->dateFor($trip->start_date);

            if ($date === null) {
                continue;
            }

            foreach ($day->activities as $activity) {
                if ($activity->start_time === null) {
                    continue;
                }

                array_push($lines, ...$this->event($trip, $activity, $date));
            }
        }

        $lines[] = 'END:VCALENDAR';

        // RFC 5545: baris maks. 75 oktet, dipisah CRLF.
        return implode("\r\n", array_map(fn (string $line): string => $this->fold($line), $lines)) . "\r\n";
    }

    /**
     * @return list<string>
     */
    private function event(Trip $trip, Activity $activity, Carbon $date): array
    {
        $start = Carbon::parse($date->toDateString() . ' ' . Activity::formatTime($activity->start_time), $trip->timezone);
        $end = $activity->end_time !== null
            ? Carbon::parse($date->toDateString() . ' ' . Activity::formatTime($activity->end_time), $trip->timezone)
            : $start->copy()->addHour();

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHour();
        }

        $location = collect([$activity->from_name, $activity->to_name])->filter()->implode(' → ');
        $description = collect([
            $activity->category->emoji() . ' ' . $activity->category->label(),
            $activity->estimated_cost > 0 ? 'Estimasi: Rp ' . number_format($activity->estimated_cost, 0, ',', '.') : null,
            $activity->notes,
        ])->filter()->implode("\n");

        $event = [
            'BEGIN:VEVENT',
            'UID:' . $activity->getKey() . '@' . Str::slug((string) config('app.name')),
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->utc()->format('Ymd\THis\Z'),
            'DTEND:' . $end->utc()->format('Ymd\THis\Z'),
            'SUMMARY:' . $this->escape($activity->title),
        ];

        if ($location !== '') {
            $event[] = 'LOCATION:' . $this->escape($location);
        }

        if ($description !== '') {
            $event[] = 'DESCRIPTION:' . $this->escape($description);
        }

        if ($activity->reminder_minutes !== null) {
            array_push(
                $event,
                'BEGIN:VALARM',
                'ACTION:DISPLAY',
                'DESCRIPTION:' . $this->escape($activity->title),
                'TRIGGER:-PT' . $activity->reminder_minutes->value . 'M',
                'END:VALARM',
            );
        }

        $event[] = 'END:VEVENT';

        return $event;
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
    }

    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $chunks = [];

        while (strlen($line) > 75) {
            // Potong di batas karakter UTF-8 agar emoji tidak rusak.
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $chunks[] = substr($line, 0, $cut);
            $line = ' ' . substr($line, $cut);
        }

        $chunks[] = $line;

        return implode("\r\n", $chunks);
    }
}
