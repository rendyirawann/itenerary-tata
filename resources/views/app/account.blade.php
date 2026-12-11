@extends('layouts.app')

@section('title', 'Akun')

@section('content')
    <h1 class="mb-6 text-3xl font-black tracking-tight text-brand-950">Akun</h1>

    {{-- Pengingat / notifikasi --}}
    <section class="card mb-5 p-5" aria-labelledby="pengingat"
             x-data="push({ vapidKey: {{ \Illuminate\Support\Js::from(config('webpush.vapid.public_key')) }}, storeUrl: '{{ route('push.store') }}', destroyUrl: '{{ route('push.destroy') }}' })">
        <div class="flex items-start gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-2xl">⏰</span>
            <div class="min-w-0 flex-1">
                <h2 id="pengingat" class="text-lg font-extrabold">Notifikasi pengingat</h2>
                <p class="mt-0.5 text-sm text-muted">Muncul sebelum kegiatan dimulai, sesuai pengaturan pengingat di tiap kegiatan.</p>
            </div>
        </div>

        <div class="mt-4">
            <template x-if="needsInstall">
                <div class="rounded-2xl bg-brand-50 p-4 text-sm">
                    <p class="font-extrabold text-brand-800">📱 Di iPhone/iPad, tambahkan dulu ke Layar Utama:</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-brand-900">
                        <li>Ketuk tombol <b>Bagikan</b> <x-icon name="share" class="inline size-4 align-text-bottom" /> di Safari.</li>
                        <li>Pilih <b>Tambah ke Layar Utama</b>, lalu <b>Tambah</b>.</li>
                        <li>Buka {{ config('app.name') }} dari ikon itu, lalu aktifkan notifikasi di sini.</li>
                    </ol>
                    <p class="mt-2 text-xs text-muted">Butuh iOS 16.4 atau lebih baru. Sambil menunggu, pakai “Simpan ke Kalender” di menu trip — alarm kalender selalu berbunyi.</p>
                </div>
            </template>

            <template x-if="!needsInstall && !supported">
                <p class="rounded-2xl bg-brand-50 p-4 text-sm text-brand-900">
                    Browser ini belum mendukung notifikasi push. Pengingat tetap muncul saat aplikasi terbuka, dan kamu bisa
                    memakai “Simpan ke Kalender” di menu trip.
                </p>
            </template>

            <template x-if="!needsInstall && supported">
                <div class="flex items-center justify-between gap-3 rounded-2xl bg-brand-50/60 p-4">
                    <div>
                        <p class="font-extrabold" x-text="subscribed ? 'Aktif di perangkat ini 💗' : 'Belum aktif di perangkat ini'"></p>
                        <p class="text-xs text-muted" x-show="permission === 'denied'">Izin notifikasi diblokir — ubah lewat pengaturan browser.</p>
                    </div>
                    <button type="button" :class="subscribed ? 'btn-soft' : 'btn-primary'" :disabled="busy" @click="subscribed ? disable() : enable()"
                            x-text="busy ? 'Sebentar…' : (subscribed ? 'Matikan' : 'Aktifkan')"></button>
                </div>
            </template>
        </div>
    </section>

    {{-- Profil --}}
    <section class="card mb-5 p-5" aria-labelledby="profil">
        <h2 id="profil" class="mb-4 text-lg font-extrabold">Profil</h2>
        <form method="POST" action="{{ route('account.update') }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true" novalidate>
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" type="text" class="input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required />
                <x-field-error name="name" />
            </div>
            <div>
                <label for="username" class="label">Username</label>
                <input id="username" name="username" type="text" class="input @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}"
                       maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" />
                <p class="mt-1.5 text-xs text-muted">Huruf kecil, angka, titik, atau garis bawah. Bisa dipakai untuk masuk.</p>
                <x-field-error name="username" />
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" class="input @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}"
                       maxlength="255" autocomplete="email" autocapitalize="none" spellcheck="false" required />
                <x-field-error name="email" />
            </div>
            <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="busy">Simpan profil</button>
        </form>
    </section>

    {{-- Password --}}
    <section class="card mb-5 p-5" aria-labelledby="keamanan">
        <h2 id="keamanan" class="mb-4 text-lg font-extrabold">Ganti password</h2>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4" x-data="{ busy: false, show: false }" @submit="busy = true" novalidate>
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="label">Password saat ini</label>
                <input id="current_password" name="current_password" :type="show ? 'text' : 'password'" autocomplete="current-password"
                       class="input {{ $errors->updatePassword->has('current_password') ? 'is-invalid' : '' }}" />
                <x-field-error name="current_password" bag="updatePassword" />
            </div>
            <div>
                <label for="new_password" class="label">Password baru</label>
                <input id="new_password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password"
                       class="input {{ $errors->updatePassword->has('password') ? 'is-invalid' : '' }}" />
                <p class="mt-1.5 text-xs text-muted">Minimal 8 karakter, ada huruf besar, huruf kecil, dan angka.</p>
                <x-field-error name="password" bag="updatePassword" />
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password" class="input" />
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold text-muted">
                <input type="checkbox" x-model="show" class="size-4 accent-brand-600" /> Tampilkan password
            </label>
            <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="busy">Ganti password</button>
        </form>
    </section>

    <section class="card p-2" aria-label="Lainnya">
        @if ($user->hasRole(['Superadmin', 'superadmin']))
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-2xl px-3 py-3 font-bold hover:bg-brand-50">
                <x-icon name="shield" class="text-brand-500" /> Panel admin <x-icon name="chevron-right" class="ml-auto size-4 text-brand-300" />
            </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 font-bold text-rose-600 hover:bg-rose-50">
                <x-icon name="logout" /> Keluar
            </button>
        </form>
    </section>
@endsection
