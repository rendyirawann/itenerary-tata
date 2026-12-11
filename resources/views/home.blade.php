@extends('layouts.base')

@section('meta_description', $brand['description'])

@section('body')
    <header class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6" style="padding-top: calc(env(safe-area-inset-top) + 1rem)">
        <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="{{ $brand['name'] }}">
            <img src="{{ $brand['logo_full_url'] }}" alt="{{ $brand['name'] }}" width="186" height="72" class="h-11 w-auto" />
        </a>
        @auth
            <a href="{{ route('trips.index') }}" class="btn-soft">Trip saya</a>
        @else
            <a href="{{ route('login') }}" class="btn-soft">Masuk</a>
        @endauth
    </header>

    <main id="konten">
        <section class="relative mx-auto max-w-5xl overflow-hidden px-4 pt-8 pb-16 text-center sm:px-6 sm:pt-16">
            <x-heart class="pointer-events-none absolute top-6 left-[6%] size-8 animate-float text-brand-200" />
            <x-heart class="pointer-events-none absolute top-24 right-[8%] size-6 animate-float text-brand-300 [animation-delay:2s]" />
            <x-heart class="pointer-events-none absolute bottom-10 left-[18%] size-5 animate-float text-brand-200 [animation-delay:1s]" />

            <p class="chip mx-auto mb-4 bg-white ring-1 ring-brand-100">💗 {{ $brand['tagline'] }}</p>
            <h1 class="mx-auto max-w-2xl text-4xl leading-tight font-black tracking-tight text-brand-950 sm:text-6xl">
                Rencanakan trip impian, <span class="bg-linear-to-r from-brand-500 to-brand-700 bg-clip-text text-transparent">hari demi hari.</span>
            </h1>
            <p class="mx-auto mt-5 max-w-xl text-lg text-muted">
                Susun jadwal harian, lokasi tujuan, budget, dan catatan pengeluaran dalam satu tempat — lengkap dengan
                checklist dan pengingat sebelum kegiatan dimulai.
            </p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @auth
                    <a href="{{ route('trips.index') }}" class="btn-primary w-full px-8 sm:w-auto">Buka trip saya <x-icon name="arrow-right" /></a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary w-full px-8 sm:w-auto">Mulai rencanakan <x-icon name="arrow-right" /></a>
                @endauth
            </div>

            {{-- Pratinjau kartu jadwal --}}
            <div class="relative mx-auto mt-14 max-w-sm text-left" aria-hidden="true">
                <div class="card rotate-[-2deg] p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="eyebrow">Day 1 · Sab, 14 Mar</p>
                            <p class="mt-1 text-xl font-black">🏝️ Labuan Bajo</p>
                        </div>
                        <span class="chip">3/5 selesai</span>
                    </div>
                    <div class="progress mt-3"><span style="width: 60%"></span></div>
                    <ul class="mt-4 space-y-3">
                        @foreach ([['07:00', 'Sunrise di Pulau Padar', '⛰️', true], ['10:30', 'Snorkeling Pink Beach', '🤿', true], ['13:00', 'Makan siang di kapal', '🍜', false]] as [$time, $title, $emoji, $done])
                            <li class="flex items-center gap-3">
                                <span class="flex size-7 items-center justify-center rounded-full {{ $done ? 'bg-brand-600 text-white' : 'border-2 border-brand-200' }}">
                                    @if ($done) <x-icon name="check" class="size-4" :stroke="3" /> @endif
                                </span>
                                <span class="w-12 text-sm font-bold text-brand-500 tabular-nums">{{ $time }}</span>
                                <span class="font-semibold {{ $done ? 'text-muted line-through' : '' }}">{{ $emoji }} {{ $title }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <section class="bg-brand-50/70 py-16" aria-labelledby="fitur">
            <div class="mx-auto max-w-5xl px-4 sm:px-6">
                <h2 id="fitur" class="text-center text-3xl font-black text-brand-950">Semua yang dibutuhkan untuk jalan-jalan</h2>
                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['🗓️', 'Jadwal per hari', 'Day 1, Day 2, dan seterusnya dengan kegiatan tanpa batas, lengkap jam mulai & selesai.'],
                        ['📍', 'Lokasi dari → ke', 'Cari tempat lewat peta atau ketik manual, lalu buka rutenya di Google Maps.'],
                        ['💰', 'Budget & estimasi', 'Tentukan budget trip dan perkiraan biaya tiap kegiatan agar tidak boncos.'],
                        ['🧾', 'Catatan pengeluaran', 'Catat setiap uang keluar per kegiatan, lihat sisa budget secara langsung.'],
                        ['✅', 'Checklist', 'Centang kegiatan yang sudah selesai dan pantau progres harian.'],
                        ['⏰', 'Pengingat', 'Notifikasi sebelum kegiatan dimulai, plus ekspor ke Kalender iPhone.'],
                    ] as [$emoji, $title, $text])
                        <div class="card p-6">
                            <div class="text-3xl">{{ $emoji }}</div>
                            <h3 class="mt-3 text-lg font-extrabold text-brand-900">{{ $title }}</h3>
                            <p class="mt-1 text-muted">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    <footer class="px-4 py-8 text-center text-sm text-muted" style="padding-bottom: calc(env(safe-area-inset-bottom) + 2rem)">
        <p class="flex items-center justify-center gap-1">Dibuat dengan <x-heart class="size-4 text-brand-500" /> untuk Tata</p>
        <p class="mt-1">&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
    </footer>
@endsection
