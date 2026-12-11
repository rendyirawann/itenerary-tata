{{-- Pesan sesi (success / error / status) dari redirect, ditampilkan sebagai toast. --}}
@php
    $flashes = array_filter([
        'success' => session('success') ?? session('status'),
        'error' => session('error'),
    ]);
    if (($flashes['success'] ?? null) === 'verification-link-sent') {
        $flashes['success'] = 'Link verifikasi baru sudah dikirim ke email kamu.';
    }
    if (($flashes['success'] ?? null) === 'password-updated') {
        $flashes['success'] = 'Password berhasil diganti. 🔒';
    }
@endphp

@if ($flashes)
    <div x-data x-init="
        @foreach ($flashes as $type => $message)
            $store.toast.{{ $type === 'error' ? 'error' : 'show' }}({{ \Illuminate\Support\Js::from($message) }});
        @endforeach
    "></div>
@endif
