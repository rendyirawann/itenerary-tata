@extends('layouts.auth')

@section('title', 'Daftar')
@section('meta_description', 'Buat akun ' . $brand['name'] . ' untuk mulai merencanakan trip.')

@section('content')
    <h1 class="text-2xl font-black text-brand-950">Buat akun ✨</h1>
    <p class="mt-1 text-muted">Gratis, cukup beberapa detik.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4" novalidate x-data="{ busy: false, show: false }" @submit="busy = true">
        @csrf
        <x-antispam />

        <div>
            <label for="name" class="label">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                   class="input @error('name') is-invalid @enderror" autocomplete="name" enterkeyhint="next" />
            <x-field-error name="name" />
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255"
                   class="input @error('email') is-invalid @enderror" autocomplete="email" autocapitalize="none" spellcheck="false" inputmode="email" enterkeyhint="next" />
            <x-field-error name="email" />
        </div>
        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                   class="input @error('password') is-invalid @enderror" autocomplete="new-password" enterkeyhint="next" />
            <p class="mt-1.5 text-xs text-muted">Minimal 8 karakter, ada huruf besar, huruf kecil, dan angka.</p>
            <x-field-error name="password" />
        </div>
        <div>
            <label for="password_confirmation" class="label">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" type="password" required
                   class="input" autocomplete="new-password" enterkeyhint="go" />
        </div>
        <label class="flex items-center gap-2 text-sm font-semibold text-muted">
            <input type="checkbox" x-model="show" class="size-4 accent-brand-600" /> Tampilkan password
        </label>

        <button type="submit" class="btn-primary w-full" :disabled="busy">Daftar</button>
    </form>

    @include('auth._social', ['label' => 'daftar'])

    <p class="mt-6 text-center text-sm text-muted">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-extrabold text-brand-600">Masuk</a>
    </p>
@endsection
