<?php

namespace App\Http\Requests\Itinerary;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi centang selesai / belum selesai.
 */
class ToggleActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('update', $trip) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_done' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['is_done' => 'status selesai'];
    }
}
