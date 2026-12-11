<?php

namespace App\Http\Requests\Itinerary;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi objek PushSubscription dari browser.
 */
class PushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            // Endpoint selalu milik layanan push browser (https).
            'endpoint' => ['required', 'string', 'url:https', 'max:500'],
            'keys.p256dh' => [$creating ? 'required' : 'nullable', 'string', 'max:255'],
            'keys.auth' => [$creating ? 'required' : 'nullable', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'endpoint' => 'endpoint notifikasi',
            'keys.p256dh' => 'kunci notifikasi',
            'keys.auth' => 'token notifikasi',
        ];
    }
}
