@extends('layouts.app')

@section('title', 'Trip Saya')

@section('content')
    <div class="mb-6 flex items-end justify-between gap-3">
        <div>
            <p class="eyebrow">Halo, {{ auth()->user()->first_name }} 👋</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight text-brand-950">Trip saya</h1>
        </div>
        <a href="{{ route('trips.create') }}" class="btn-primary hidden sm:inline-flex"><x-icon name="plus" /> Trip baru</a>
    </div>

    @if ($upcoming->isEmpty() && $past->isEmpty())
        <div class="card px-6 py-12 text-center">
            <div class="mx-auto flex size-20 animate-float items-center justify-center rounded-full bg-brand-50 text-4xl">🧳</div>
            <h2 class="mt-5 text-xl font-extrabold">Belum ada trip</h2>
            <p class="mx-auto mt-1 max-w-xs text-muted">Mau ke Labuan Bajo, Bali, atau Jogja? Yuk mulai susun rencananya.</p>
            <a href="{{ route('trips.create') }}" class="btn-primary mt-6"><x-icon name="plus" /> Buat trip pertama</a>
        </div>
    @endif

    @if ($upcoming->isNotEmpty())
        <section aria-labelledby="trip-upcoming">
            <h2 id="trip-upcoming" class="sr-only">Trip mendatang</h2>
            <div class="space-y-4">
                @foreach ($upcoming as $trip)
                    @include('app.trips._card', ['trip' => $trip])
                @endforeach
            </div>
        </section>
    @endif

    @if ($past->isNotEmpty())
        <section class="mt-10" aria-labelledby="trip-past" x-data="{ open: {{ $upcoming->isEmpty() ? 'true' : 'false' }} }">
            <button type="button" class="flex w-full items-center justify-between py-2" @click="open = !open" :aria-expanded="open.toString()">
                <h2 id="trip-past" class="text-lg font-extrabold text-brand-900">Kenangan trip ({{ $past->count() }}) 📸</h2>
                <x-icon name="chevron-down" class="size-5 text-brand-400 transition" ::class="open && 'rotate-180'" />
            </button>
            <div x-show="open" x-cloak class="mt-3 space-y-4">
                @foreach ($past as $trip)
                    @include('app.trips._card', ['trip' => $trip, 'muted' => true])
                @endforeach
            </div>
        </section>
    @endif
@endsection
