<?php

namespace App\Http\Requests\Itinerary;

use App\Enums\ActivityCategory;
use App\Enums\ReminderOffset;
use App\Http\Requests\Itinerary\Concerns\NormalizesInput;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan bersama untuk menambah dan mengubah kegiatan.
 */
abstract class ActivityRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('update', $trip) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $nullable = ['start_time', 'end_time', 'notes', 'reminder_minutes'];

        foreach (['from', 'to'] as $prefix) {
            foreach (['name', 'address', 'lat', 'lng', 'place_id'] as $field) {
                $nullable[] = "{$prefix}_{$field}";
            }
        }

        $this->normalize(['estimated_cost'], $nullable);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Trip $trip */
        $trip = $this->route('trip');

        $rules = [
            'trip_day_id' => [
                'required',
                'string',
                // Hari harus milik trip yang sama (mencegah IDOR lintas trip).
                Rule::exists('trip_days', 'id')->where('trip_id', $trip->getKey()),
            ],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::enum(ActivityCategory::class)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'estimated_cost' => ['nullable', 'integer', 'min:0', 'max:' . config('itinerary.max_amount')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reminder_minutes' => ['nullable', 'integer', Rule::enum(ReminderOffset::class)],
        ];

        foreach (['from', 'to'] as $prefix) {
            $rules["{$prefix}_name"] = ['nullable', 'string', 'max:255'];
            $rules["{$prefix}_address"] = ['nullable', 'string', 'max:255'];
            $rules["{$prefix}_lat"] = ['nullable', 'numeric', 'between:-90,90', "required_with:{$prefix}_lng"];
            $rules["{$prefix}_lng"] = ['nullable', 'numeric', 'between:-180,180', "required_with:{$prefix}_lat"];
            $rules["{$prefix}_place_id"] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'trip_day_id.exists' => 'Hari yang dipilih tidak ada di trip ini.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM, contoh 08:30.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM, contoh 10:00.',
            'reminder_minutes.enum' => 'Pilihan pengingat tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'trip_day_id' => 'hari',
            'title' => 'nama kegiatan',
            'category' => 'kategori',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
            'from_name' => 'lokasi asal',
            'from_address' => 'alamat asal',
            'from_lat' => 'koordinat asal',
            'from_lng' => 'koordinat asal',
            'to_name' => 'lokasi tujuan',
            'to_address' => 'alamat tujuan',
            'to_lat' => 'koordinat tujuan',
            'to_lng' => 'koordinat tujuan',
            'estimated_cost' => 'estimasi dana',
            'notes' => 'catatan',
            'reminder_minutes' => 'pengingat',
        ];
    }

    /**
     * Data siap simpan; estimasi kosong dianggap 0.
     *
     * @return array<string, mixed>
     */
    public function activityData(): array
    {
        $data = $this->validated();
        $data['estimated_cost'] = (int) ($data['estimated_cost'] ?? 0);

        if (array_key_exists('reminder_minutes', $data) && $data['reminder_minutes'] !== null) {
            $data['reminder_minutes'] = (int) $data['reminder_minutes'];
        }

        return $data;
    }
}
