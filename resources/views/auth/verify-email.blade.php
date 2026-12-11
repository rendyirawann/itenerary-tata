@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('content')
    <div class="text-center">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-50 text-3xl">📬</div>
        <h1 class="mt-4 text-2xl font-black text-brand-950">Cek email kamu</h1>
        <p class="mt-2 text-muted">
            Kami sudah mengirim link verifikasi ke <b class="text-ink">{{ auth()->user()->email }}</b>.
            Klik link tersebut untuk melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <button type="submit" class="btn-primary w-full" :disabled="busy">Kirim ulang link verifikasi</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn-ghost w-full">Keluar</button>
    </form>
@endsection
