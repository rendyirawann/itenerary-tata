@extends('layouts.auth')

@section('title', 'Masuk')
@section('meta_description', 'Masuk ke ' . $brand['name'] . ' untuk melihat dan menyusun rencana trip.')

@section('content')
    @php
        $seconds = (int) $errors->first('seconds');
        $identifierError = $errors->first('email');
    @endphp

    <h1 class="text-2xl font-black text-brand-950">Hai, selamat datang! 💗</h1>
    <p class="mt-1 text-muted">Masuk untuk lanjut menyusun trip.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" novalidate
          x-data="{ busy: false, identifier: {{ \Illuminate\Support\Js::from(old('email', '')) }} }"
          @submit="busy = true; $dispatch('remember-account', identifier)">
        @csrf
        <x-antispam />

        {{-- Akun yang pernah dipakai di perangkat ini (tanpa password). --}}
        <div x-data="savedAccounts" x-show="accounts.length && !identifier" x-cloak @remember-account.window="remember($event.detail)">
            <p class="mb-2 flex items-center justify-between text-xs font-bold text-muted">
                <span>Masuk sebagai</span>
                <button type="button" class="text-brand-600" @click="forget()">Hapus</button>
            </p>
            <div class="flex flex-wrap gap-2">
                <template x-for="account in accounts" :key="account">
                    <button type="button" class="chip !px-3 !py-2 !text-sm" @click="identifier = account; $nextTick(() => document.getElementById('password').focus())">
                        <x-icon name="user" class="size-4" /> <span x-text="account"></span>
                    </button>
                </template>
            </div>
        </div>

        <div>
            <label for="identifier" class="label">Email atau username</label>
            <input id="identifier" name="email" type="text" x-model="identifier" required
                   class="input {{ $identifierError ? 'is-invalid' : '' }}" placeholder="email atau username"
                   autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="email" enterkeyhint="next"
                   @if ($identifierError) aria-invalid="true" aria-describedby="identifier-error" @endif />
            @if ($identifierError)
                <p id="identifier-error" class="field-error" role="alert" x-data="countdown({{ $seconds }})">
                    <x-icon name="info" class="mt-0.5 size-4" />
                    <span>
                        @if ($seconds > 0)
                            <span x-show="left > 0">Terlalu banyak percobaan. Coba lagi dalam <b x-text="left"></b> detik.</span>
                            <span x-show="left <= 0" x-cloak>Silakan coba masuk lagi.</span>
                        @else
                            {{ $identifierError }}
                        @endif
                    </span>
                </p>
            @endif
        </div>

        <div x-data="passwordField">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="label !mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-sm font-bold text-brand-600">Lupa password?</a>
            </div>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                       class="input pr-12 @error('password') is-invalid @enderror" placeholder="••••••••" autocomplete="current-password" enterkeyhint="go" />
                <button type="button" class="absolute top-1/2 right-1.5 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-xl text-brand-400 hover:bg-brand-50"
                        @click="toggle()" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" :aria-pressed="show.toString()">
                    <x-icon name="eye" class="size-5" x-show="!show" />
                    <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                </button>
            </div>
            <x-field-error name="password" />
        </div>

        <label class="flex items-center gap-2.5 text-[15px] font-semibold">
            <input type="checkbox" name="remember" value="1" class="size-5 rounded accent-brand-600" @checked(old('remember', true)) />
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn-primary w-full" :disabled="busy">
            <span x-show="!busy">Masuk</span>
            <span x-show="busy" x-cloak class="flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Masuk…</span>
        </button>
    </form>

    @include('auth._social')

    @if (($appSettings['allow_registration'] ?? '0') === '1')
        <p class="mt-6 text-center text-sm text-muted">
            Belum punya akun? <a href="{{ route('register') }}" class="font-extrabold text-brand-600">Daftar</a>
        </p>
    @endif
@endsection
