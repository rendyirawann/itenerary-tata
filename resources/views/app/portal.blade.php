{{--
    Menu pilihan setelah login, ala layar "Siapa yang nonton?" Netflix:
    tiap tujuan berupa kotak avatar berbentuk hati, dengan hati pink yang
    melayang naik di latar. Hanya untuk user yang punya akses panel admin.
--}}
@extends('layouts.base')

@section('title', 'Mau ke mana?')
@section('meta_description', 'Pilih tujuanmu: rencanakan trip atau buka panel admin Itenerary Tata.')

@section('body')
    @php
        $firstName = \Illuminate\Support\Str::of($user->name)->trim()->before(' ')->value() ?: $user->name;

        $choices = [
            [
                'url' => route('trips.index'),
                'label' => 'Trip Saya',
                'hint' => $tripCount > 0 ? $tripCount . ' trip tersimpan' : 'Belum ada trip',
                'icon' => 'suitcase',
                'tile' => 'bg-linear-to-br from-brand-300 via-brand-500 to-brand-600',
                'heart' => 'text-white',
                'iconColor' => 'text-brand-600',
            ],
            [
                'url' => route('dashboard'),
                'label' => 'Panel Admin',
                'hint' => 'Akun & pengaturan',
                'icon' => 'shield',
                'tile' => 'bg-linear-to-br from-brand-600 via-brand-700 to-brand-950',
                'heart' => 'text-white',
                'iconColor' => 'text-brand-800',
            ],
            [
                'url' => route('trips.create'),
                'label' => 'Trip Baru',
                'hint' => 'Mulai rencana',
                'icon' => 'plus',
                'tile' => 'border-2 border-dashed border-brand-300 bg-brand-50',
                'heart' => 'text-brand-200',
                'iconColor' => 'text-brand-600',
            ],
        ];

        // [posisi kiri %, ukuran, jeda (detik), durasi (detik), warna]
        $risingHearts = [
            [4, 'size-4', 0, 11, 'text-brand-300'],
            [13, 'size-6', 3, 13, 'text-brand-200'],
            [22, 'size-3', 6, 10, 'text-brand-400/70'],
            [31, 'size-5', 1.5, 12, 'text-brand-300'],
            [43, 'size-8', 8, 15, 'text-brand-200'],
            [53, 'size-4', 4, 11, 'text-brand-400/60'],
            [62, 'size-6', 9.5, 13, 'text-brand-300'],
            [71, 'size-3', 2, 9, 'text-brand-400/70'],
            [80, 'size-7', 5, 14, 'text-brand-200'],
            [88, 'size-4', 7, 10, 'text-brand-300'],
            [94, 'size-5', 11, 12, 'text-brand-200'],
        ];
    @endphp

    {{-- Hati pink melayang naik di latar --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        @foreach ($risingHearts as [$left, $size, $delay, $duration, $color])
            <x-heart class="absolute -bottom-12 opacity-0 motion-safe:animate-rise {{ $size }} {{ $color }}"
                     style="left: {{ $left }}%; animation-delay: {{ $delay }}s; animation-duration: {{ $duration }}s" />
        @endforeach
    </div>

    <main id="konten" class="relative mx-auto flex w-full max-w-4xl flex-col px-5"
          style="min-height: 100vh; min-height: 100dvh; padding-top: calc(env(safe-area-inset-top) + 1rem); padding-bottom: calc(env(safe-area-inset-bottom) + 1.25rem)">
        <header class="flex items-center gap-2">
            <img src="{{ $brand['logo_url'] }}" alt="" width="36" height="36" class="size-9 rounded-xl shadow-soft" />
            <span class="text-lg font-black tracking-tight text-brand-900">Itenerary <span class="text-brand-600">Tata</span></span>
        </header>

        <section class="flex flex-1 flex-col items-center justify-center py-10 text-center" aria-labelledby="judul-menu">
            <x-heart class="mb-3 size-9 text-brand-500 drop-shadow-sm motion-safe:animate-heartbeat" />
            <h1 id="judul-menu" class="text-[1.75rem] leading-tight font-black tracking-tight text-brand-950 sm:text-5xl">
                Mau ke mana, {{ $firstName }}?
            </h1>
            <p class="mt-2 text-[15px] text-muted sm:text-lg">Pilih salah satu, nanti bisa pindah kapan saja 💗</p>

            <ul class="mt-10 flex flex-wrap justify-center gap-x-5 gap-y-8 min-[360px]:gap-x-6 sm:mt-14 sm:gap-x-10">
                @foreach ($choices as $i => $choice)
                    <li class="motion-safe:animate-pop" style="animation-delay: {{ 120 + $i * 110 }}ms; animation-fill-mode: both">
                        <a href="{{ $choice['url'] }}" class="group flex w-28 flex-col items-center gap-3 rounded-3xl outline-none min-[360px]:w-32 sm:w-40">
                            <span class="relative grid size-28 place-items-center overflow-hidden rounded-[1.75rem] shadow-pop ring-4 ring-transparent ring-offset-4 ring-offset-white transition duration-200 group-hover:-translate-y-1 group-hover:ring-brand-400 group-focus-visible:ring-brand-500 group-active:scale-95 min-[360px]:size-32 sm:size-40 {{ $choice['tile'] }}">
                                <x-heart class="absolute top-3 left-3 size-4 {{ $choice['heart'] }} opacity-40" />
                                <x-heart class="absolute right-3.5 bottom-3 size-6 {{ $choice['heart'] }} opacity-30" />
                                <span class="relative grid place-items-center transition duration-300 group-hover:scale-110">
                                    <x-heart class="size-16 drop-shadow-md min-[360px]:size-20 sm:size-24 {{ $choice['heart'] }}" />
                                    <x-icon :name="$choice['icon']" class="absolute -mt-1 size-7 min-[360px]:size-8 sm:size-9 {{ $choice['iconColor'] }}" />
                                </span>
                            </span>
                            <span class="text-base font-extrabold text-muted transition group-hover:text-brand-900 sm:text-lg">{{ $choice['label'] }}</span>
                            <span class="-mt-2 text-xs font-semibold text-muted/80">{{ $choice['hint'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <form method="POST" action="{{ route('logout') }}" class="mt-12">
                @csrf
                <button type="submit"
                        class="min-h-11 rounded-full border-2 border-brand-300 bg-white/70 px-7 py-2 text-sm font-extrabold tracking-[0.2em] text-brand-700 uppercase transition hover:border-brand-500 hover:bg-white hover:text-brand-900 active:scale-95">
                    Keluar
                </button>
            </form>
        </section>

        <footer class="text-center text-xs text-muted">
            &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
        </footer>
    </main>
@endsection
