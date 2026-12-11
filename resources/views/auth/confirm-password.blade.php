@extends('layouts.auth')

@section('title', 'Konfirmasi Password')

@section('content')
    <h1 class="text-2xl font-black text-brand-950">Konfirmasi dulu ya 🔐</h1>
    <p class="mt-1 text-muted">Ini area yang aman. Masukkan password untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-4" novalidate x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <div x-data="passwordField">
            <label for="password" class="label">Password</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autofocus
                       class="input pr-12 @error('password') is-invalid @enderror" autocomplete="current-password" />
                <button type="button" class="absolute top-1/2 right-1.5 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-xl text-brand-400 hover:bg-brand-50"
                        @click="toggle()" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                    <x-icon name="eye" class="size-5" x-show="!show" />
                    <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                </button>
            </div>
            <x-field-error name="password" />
        </div>
        <button type="submit" class="btn-primary w-full" :disabled="busy">Konfirmasi</button>
    </form>
@endsection
