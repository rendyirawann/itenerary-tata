<?php

namespace App\Http\Requests\Itinerary;

use App\Http\Requests\Itinerary\Concerns\NormalizesInput;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi menambah / mengubah judul hari.
 */
class TripDayRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('update', $trip) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->normalize([], ['title', 'notes']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'judul hari', 'notes' => 'catatan hari'];
    }
}
