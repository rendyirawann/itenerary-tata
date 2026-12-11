<?php

namespace App\Http\Requests\Itinerary;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi berbagi trip ke pengguna lain (hanya pemilik).
 */
class StoreTripMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('manageMembers', $trip) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['identifier' => 'email atau username'];
    }
}
