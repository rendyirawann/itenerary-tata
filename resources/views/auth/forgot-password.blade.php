@extends('layouts.auth')

@section('title', 'Lupa Password')
@section('meta_description', 'Atur ulang password akun ' . $brand['name'] . '.')

@section('content')
    <h1 class="text-2xl font-black text-brand-950">Lupa password? 🔑</h1>
    <p class="mt-1 text-muted">Masukkan email akunmu, kami kirimkan link untuk membuat password baru.</p>

    @if (session('status'))
        <div class="mt-5 rounded-2xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4" novalidate x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-antispam />

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="input @error('email') is-invalid @enderror" autocomplete="email" autocapitalize="none" spellcheck="false" inputmode="email" enterkeyhint="send" />
            <x-field-error name="email" />
        </div>

        <button type="submit" class="btn-primary w-full" :disabled="busy">Kirim link reset</button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Ingat lagi? <a href="{{ route('login') }}" class="font-extrabold text-brand-600">Kembali masuk</a>
    </p>
@endsection
