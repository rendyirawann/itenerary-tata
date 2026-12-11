<?php

namespace App\Http\Requests\Itinerary\Concerns;

/**
 * Merapikan input dari form mobile sebelum divalidasi.
 *
 * Nominal diketik dengan pemisah ribuan ("Rp 1.750.000") sehingga semua
 * karakter non-digit dibuang; string kosong diubah menjadi null agar aturan
 * "nullable" bekerja.
 */
trait NormalizesInput
{
    /**
     * @param  list<string>  $moneyFields
     * @param  list<string>  $nullableFields
     */
    protected function normalize(array $moneyFields = [], array $nullableFields = []): void
    {
        $changes = [];

        foreach ($moneyFields as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = $this->input($field);

            if (is_int($value)) {
                continue;
            }

            $digits = preg_replace('/\D+/', '', (string) $value);
            $changes[$field] = $digits === '' ? null : (int) $digits;
        }

        foreach ($nullableFields as $field) {
            if ($this->has($field) && is_string($this->input($field)) && trim($this->input($field)) === '') {
                $changes[$field] = null;
            }
        }

        if ($changes !== []) {
            $this->merge($changes);
        }
    }
}
