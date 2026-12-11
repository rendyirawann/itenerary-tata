@extends('layouts.app')

@php
    $editing = $trip->exists;
    $emojis = ['🏝️', '⛰️', '🏖️', '🌋', '🏯', '🗼', '🌸', '🐠', '⛵', '🚂', '✈️', '🏕️', '🍜', '🛍️', '💗', '🧳'];
    $timezoneOptions = collect($timezones)->map(fn ($label, $value) => [
        'value' => $value,
        'label' => \Illuminate\Support\Str::before($label, ' — '),
        'hint' => \Illuminate\Support\Str::contains($label, ' — ') ? \Illuminate\Support\Str::after($label, ' — ') : $value,
    ])->values()->all();
    $currentEmoji = old('cover_emoji', $trip->cover_emoji ?: '🏝️');
    $currentDestination = old('destination', $trip->destination);
    $destinationValue = filled($currentDestination)
        ? ['name' => $currentDestination, 'address' => null, 'lat' => null, 'lng' => null, 'place_id' => null]
        : null;
@endphp

@section('title', $editing ? 'Ubah Trip' : 'Trip Baru')
@section('back', $editing ? route('trips.show', $trip) : route('trips.index'))
@section('hide_nav', '1')

@section('content')
    <h1 class="mb-1 text-3xl font-black tracking-tight text-brand-950">{{ $editing ? 'Ubah trip' : 'Trip baru ✨' }}</h1>
    <p class="mb-6 text-muted">{{ $editing ? 'Perbarui detail perjalanan.' : 'Isi garis besarnya dulu, jadwal harian bisa diisi setelah ini.' }}</p>

    <form method="POST" action="{{ $editing ? route('trips.update', $trip) : route('trips.store') }}" class="space-y-5" novalidate
          x-data="{ busy: false, emoji: {{ \Illuminate\Support\Js::from($currentEmoji) }}, destination: {{ \Illuminate\Support\Js::from($destinationValue) }} }"
          @submit="busy = true">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card space-y-5 p-5">
            <fieldset class="min-w-0">
                <legend class="label">Ikon trip</legend>
                <input type="hidden" name="cover_emoji" :value="emoji" />
                <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none">
                    @foreach ($emojis as $emoji)
                        <button type="button" @click="emoji = '{{ $emoji }}'" aria-label="Pilih ikon {{ $emoji }}"
                                class="flex size-12 shrink-0 items-center justify-center rounded-2xl text-2xl ring-1 transition"
                                :class="emoji === '{{ $emoji }}' ? 'bg-brand-100 ring-2 ring-brand-500 scale-105' : 'bg-white ring-brand-100'">
                            {{ $emoji }}
                        </button>
                    @endforeach
                </div>
                <x-field-error name="cover_emoji" />
            </fieldset>

            <div>
                <label for="title" class="label">Nama trip</label>
                <input id="title" name="title" type="text" value="{{ old('title', $trip->title) }}" maxlength="120" required
                       class="input @error('title') is-invalid @enderror" placeholder="Mis. Trip ke Labuan Bajo" autocomplete="off" />
                <x-field-error name="title" />
            </div>

            <div>
                <label for="destination" class="label">Tujuan <span class="font-semibold text-muted">(opsional)</span></label>
                <x-place-input id="destination" model="destination" placeholder="Cari kota, pulau, atau tempat" maxlength="160"
                               :invalid="$errors->has('destination')" />
                <input type="hidden" name="destination" value="{{ $currentDestination }}" :value="destination?.name ?? ''" />
                <p class="mt-1.5 text-xs text-muted">Ketik untuk melihat saran tempat, atau pakai teks yang kamu ketik.</p>
                <x-field-error name="destination" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="start_date" class="label">Berangkat</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $trip->start_date?->toDateString()) }}"
                           class="input @error('start_date') is-invalid @enderror" />
                    <x-field-error name="start_date" />
                </div>
                <div>
                    <label for="end_date" class="label">Pulang</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $trip->end_date?->toDateString()) }}"
                           class="input @error('end_date') is-invalid @enderror" />
                    <x-field-error name="end_date" />
                </div>
                <p class="col-span-2 -mt-1 text-xs text-muted">
                    Hari (Day 1, Day 2, …) dibuat otomatis dari tanggal. Boleh dikosongkan dulu kalau belum pasti.
                </p>
            </div>

            <div>
                <label for="timezone" class="label">Zona waktu tujuan</label>
                <x-select id="timezone" name="timezone" :options="$timezoneOptions" :value="old('timezone', $trip->timezone ?: config('app.timezone'))"
                          search="Cari zona waktu…" :invalid="$errors->has('timezone')" />
                <p class="mt-1.5 text-xs text-muted">Labuan Bajo, Bali & Lombok pakai WITA — pengingat akan menyesuaikan.</p>
                <x-field-error name="timezone" />
            </div>
        </div>

        <div class="card space-y-5 p-5">
            <div>
                <label for="budget" class="label">Budget trip</label>
                <x-money-input id="budget" name="budget" :value="old('budget', $trip->budget ?: null)" :presets="[1000000, 2500000, 5000000, 10000000]"
                               :invalid="$errors->has('budget')" />
                <x-field-error name="budget" />
            </div>

            <div>
                <label for="notes" class="label">Catatan <span class="font-semibold text-muted">(opsional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000" class="input @error('notes') is-invalid @enderror"
                          placeholder="Mis. bawa sunscreen, kamera underwater, power bank…">{{ old('notes', $trip->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>

        <div class="sticky bottom-0 -mx-4 bg-linear-to-t from-white via-white to-white/0 px-4 pt-4 safe-bottom">
            <button type="submit" class="btn-primary w-full" :disabled="busy">
                <span x-show="!busy">{{ $editing ? 'Simpan perubahan' : 'Buat trip' }}</span>
                <span x-show="busy" x-cloak>Menyimpan…</span>
            </button>
        </div>
    </form>

    @if ($editing && auth()->user()->can('delete', $trip))
        <form method="POST" action="{{ route('trips.destroy', $trip) }}" class="mt-6"
              x-data x-confirm="{ title: 'Hapus trip ini?', message: {{ \Illuminate\Support\Js::from('"' . $trip->title . '" beserta semua jadwal & pengeluarannya akan dihapus permanen.') }}, confirmLabel: 'Hapus trip' }">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-danger w-full"><x-icon name="trash" /> Hapus trip</button>
        </form>
    @endif
@endsection
