<?php

namespace App\Enums;

/**
 * Berapa menit sebelum jam mulai kegiatan pengingat dikirim.
 * Nilai disimpan di activities.reminder_minutes (null = tanpa pengingat).
 */
enum ReminderOffset: int
{
    case AtStart = 0;
    case FiveMinutes = 5;
    case TenMinutes = 10;
    case FifteenMinutes = 15;
    case ThirtyMinutes = 30;
    case OneHour = 60;
    case TwoHours = 120;
    case OneDay = 1440;

    public function label(): string
    {
        return match ($this) {
            self::AtStart => 'Tepat saat mulai',
            self::FiveMinutes => '5 menit sebelum',
            self::TenMinutes => '10 menit sebelum',
            self::FifteenMinutes => '15 menit sebelum',
            self::ThirtyMinutes => '30 menit sebelum',
            self::OneHour => '1 jam sebelum',
            self::TwoHours => '2 jam sebelum',
            self::OneDay => '1 hari sebelum',
        };
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
        ], self::cases());
    }
}
