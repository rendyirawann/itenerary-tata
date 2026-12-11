<?php

namespace App\Http\Requests\Itinerary;

use App\Http\Requests\Itinerary\Concerns\NormalizesInput;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan bersama untuk membuat dan mengubah trip.
 */
abstract class TripRequest extends FormRequest
{
    use NormalizesInput;

    protected function prepareForValidation(): void
    {
        $this->normalize(['budget'], ['destination', 'cover_emoji', 'start_date', 'end_date', 'notes']);

        if (! $this->filled('timezone')) {
            $this->merge(['timezone' => config('app.timezone')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:160'],
            'cover_emoji' => ['nullable', 'string', 'max:16'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_date'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'timezone' => ['required', 'string', Rule::in(array_keys((array) config('itinerary.timezones')))],
            'budget' => ['nullable', 'integer', 'min:0', 'max:' . config('itinerary.max_amount')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Batasi panjang trip agar tidak membuat ratusan hari sekaligus.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled(['start_date', 'end_date'])) {
                    return;
                }

                $days = Carbon::parse($this->input('start_date'))->diffInDays(Carbon::parse($this->input('end_date'))) + 1;
                $max = (int) config('itinerary.max_days');

                if ($days > $max) {
                    $validator->errors()->add('end_date', "Lama trip maksimal {$max} hari.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'nama trip',
            'destination' => 'tujuan',
            'cover_emoji' => 'emoji',
            'start_date' => 'tanggal berangkat',
            'end_date' => 'tanggal pulang',
            'timezone' => 'zona waktu',
            'budget' => 'budget',
            'notes' => 'catatan',
        ];
    }

    /**
     * Data siap simpan; budget kosong dianggap 0.
     *
     * @return array<string, mixed>
     */
    public function tripData(): array
    {
        $data = $this->validated();
        $data['budget'] = (int) ($data['budget'] ?? 0);

        return $data;
    }

    protected function trip(): ?Trip
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip ? $trip : null;
    }
}
