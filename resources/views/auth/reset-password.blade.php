@extends('layouts.auth')

@section('title', 'Buat Password Baru')

@section('content')
    <h1 class="text-2xl font-black text-brand-950">Buat password baru 🔒</h1>
    <p class="mt-1 text-muted">Gunakan password yang belum pernah dipakai di tempat lain.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4" novalidate x-data="{ busy: false, show: false }" @submit="busy = true">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}" />

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required
                   class="input @error('email') is-invalid @enderror" autocomplete="username" autocapitalize="none" spellcheck="false" />
            <x-field-error name="email" />
        </div>
        <div>
            <label for="password" class="label">Password baru</label>
            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                   class="input @error('password') is-invalid @enderror" autocomplete="new-password" />
            <p class="mt-1.5 text-xs text-muted">Minimal 8 karakter, ada huruf besar, huruf kecil, dan angka.</p>
            <x-field-error name="password" />
        </div>
        <div>
            <label for="password_confirmation" class="label">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" type="password" required
                   class="input" autocomplete="new-password" />
        </div>
        <label class="flex items-center gap-2 text-sm font-semibold text-muted">
            <input type="checkbox" x-model="show" class="size-4 accent-brand-600" /> Tampilkan password
        </label>

        <button type="submit" class="btn-primary w-full" :disabled="busy">Simpan password</button>
    </form>
@endsection
