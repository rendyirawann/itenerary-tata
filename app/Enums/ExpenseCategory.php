<?php

namespace App\Enums;

/**
 * Kategori pengeluaran. Nilai disimpan di expenses.category.
 */
enum ExpenseCategory: string
{
    case Food = 'food';
    case Transport = 'transport';
    case Ticket = 'ticket';
    case Stay = 'stay';
    case Shopping = 'shopping';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Food => 'Makan & Minum',
            self::Transport => 'Transportasi',
            self::Ticket => 'Tiket Masuk / Tur',
            self::Stay => 'Penginapan',
            self::Shopping => 'Belanja & Oleh-oleh',
            self::Other => 'Lainnya',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Food => '🍽️',
            self::Transport => '🚕',
            self::Ticket => '🎟️',
            self::Stay => '🛏️',
            self::Shopping => '🎁',
            self::Other => '💸',
        };
    }

    /**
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
