<?php

namespace App\Http\Requests\Itinerary;

use App\Enums\ExpenseCategory;
use App\Http\Requests\Itinerary\Concerns\NormalizesInput;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan bersama untuk mencatat dan mengubah pengeluaran.
 */
abstract class ExpenseRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('update', $trip) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->normalize(['amount'], ['activity_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Trip $trip */
        $trip = $this->route('trip');

        return [
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1', 'max:' . config('itinerary.max_amount')],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'activity_id' => [
                'nullable',
                'string',
                Rule::exists('activities', 'id')->where('trip_id', $trip->getKey()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity_id.exists' => 'Kegiatan yang dipilih tidak ada di trip ini.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'keterangan',
            'amount' => 'nominal',
            'category' => 'kategori',
            'activity_id' => 'kegiatan',
        ];
    }
}
