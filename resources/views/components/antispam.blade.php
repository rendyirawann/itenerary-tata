{{--
    Anti-spam untuk form publik: honeypot + jebakan waktu (+ Turnstile opsional).
    Diverifikasi oleh middleware App\Http\Middleware\ProtectAgainstSpam.
--}}
@php($field = config('security.spam.honeypot_field', 'website'))

<div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
    <label>Jangan diisi
        <input type="text" name="{{ $field }}" value="" tabindex="-1" autocomplete="off" />
    </label>
</div>
<input type="hidden" name="_ts" value="{{ encrypt(now()->getTimestamp()) }}" />

@if (config('security.turnstile.enabled') && config('security.turnstile.site_key'))
    <div class="cf-turnstile my-1 flex justify-center" data-sitekey="{{ config('security.turnstile.site_key') }}" data-theme="light" data-language="id"></div>
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
