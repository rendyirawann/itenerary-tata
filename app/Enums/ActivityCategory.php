<?php

namespace App\Enums;

/**
 * Jenis kegiatan di jadwal trip. Nilai disimpan di activities.category.
 */
enum ActivityCategory: string
{
    case Sightseeing = 'sightseeing';
    case Food = 'food';
    case Transport = 'transport';
    case Stay = 'stay';
    case Shopping = 'shopping';
    case Activity = 'activity';
    case Other = 'other';

    /** Label Bahasa Indonesia untuk UI. */
    public function label(): string
    {
        return match ($this) {
            self::Sightseeing => 'Wisata',
            self::Food => 'Makan & Kuliner',
            self::Transport => 'Perjalanan',
            self::Stay => 'Penginapan',
            self::Shopping => 'Belanja',
            self::Activity => 'Aktivitas',
            self::Other => 'Lainnya',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Sightseeing => '🏝️',
            self::Food => '🍜',
            self::Transport => '🚗',
            self::Stay => '🏨',
            self::Shopping => '🛍️',
            self::Activity => '🎯',
            self::Other => '📌',
        };
    }

    /**
     * Daftar pilihan untuk dropdown di frontend.
     *
     * @return list<array{value: string, label: string, emoji: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
            'emoji' => $case->emoji(),
        ], self::cases());
    }
}
