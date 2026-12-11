<?php

namespace App\Support;

/**
 * Format uang rupiah untuk tampilan Blade (sama dengan resources/js/lib/format.js).
 */
final class Money
{
    /** "Rp 1.750.000" */
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp ' . number_format((int) ($amount ?? 0), 0, ',', '.');
    }

    /** Versi ringkas untuk ruang sempit: "Rp1,75 jt", "Rp350 rb". */
    public static function short(int|float|null $amount): string
    {
        $value = (int) ($amount ?? 0);
        $abs = abs($value);
        $sign = $value < 0 ? '-' : '';

        return match (true) {
            $abs >= 1_000_000_000 => $sign . 'Rp' . self::trim($abs / 1_000_000_000) . ' M',
            $abs >= 1_000_000 => $sign . 'Rp' . self::trim($abs / 1_000_000) . ' jt',
            $abs >= 1_000 => $sign . 'Rp' . self::trim($abs / 1_000) . ' rb',
            default => $sign . 'Rp' . $abs,
        };
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
