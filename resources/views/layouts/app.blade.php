{{--
    Layout aplikasi (setelah login): header ringkas, konten, navigasi bawah
    ala aplikasi HP. Halaman mengisi @section('content') dan boleh mengganti
    tombol kembali lewat @section('back', route(...)).
--}}
@extends('layouts.base')

@section('body')
    @php
        $user = auth()->user();
        $back = trim($__env->yieldContent('back'));
        $isAdmin = $user?->hasRole(['Superadmin', 'superadmin']);
    @endphp

    <header class="sticky top-0 z-30 border-b border-brand-100/70 bg-white/90 backdrop-blur-md"
            style="padding-top: env(safe-area-inset-top)">
        <div class="mx-auto flex h-16 max-w-3xl items-center gap-2 px-3 sm:px-4">
            @if ($back !== '')
                <a href="{{ $back }}" class="btn-icon -ml-1" aria-label="Kembali">
                    <x-icon name="chevron-left" class="size-6" />
                </a>
            @endif

            <a href="{{ route('trips.index') }}" class="flex min-w-0 items-center gap-2" aria-label="{{ $brand['name'] }} — daftar trip">
                <img src="{{ $brand['logo_url'] }}" alt="" width="36" height="36" class="size-9 rounded-xl" />
                <span class="truncate text-lg font-black tracking-tight text-brand-900">
                    Itenerary <span class="text-brand-600">Tata</span>
                </span>
            </a>

            <div class="ml-auto flex items-center gap-1">
                {{-- Lonceng pengingat --}}
                <div class="relative" x-data="notifications({ url: '{{ route('notifications.index') }}', readUrl: '{{ route('notifications.read') }}' })"
                     @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" class="btn-icon relative" @click="toggle()" :aria-expanded="open.toString()" aria-label="Notifikasi pengingat">
                        <x-icon name="bell" class="size-6" />
                        <span x-show="unread > 0" x-cloak x-text="unread > 9 ? '9+' : unread"
                              class="absolute top-1.5 right-1.5 flex min-w-4.5 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] leading-4.5 font-black text-white ring-2 ring-white"></span>
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right
                         class="fixed inset-x-3 top-[calc(env(safe-area-inset-top)+4.25rem)] z-40 max-h-[70vh] overflow-y-auto rounded-3xl border border-brand-100 bg-white p-2 shadow-pop sm:absolute sm:inset-x-auto sm:top-12 sm:right-0 sm:w-96">
                        <p class="px-3 pt-2 pb-1 eyebrow">Pengingat</p>
                        <template x-for="item in items" :key="item.id">
                            <a :href="item.url" class="flex gap-3 rounded-2xl px-3 py-2.5 hover:bg-brand-50" :class="!item.read && 'bg-brand-50/60'">
                                <span class="text-xl">⏰</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold" x-text="item.title"></span>
                                    <span class="block text-sm text-muted" x-text="item.body"></span>
                                    <span class="block text-xs text-brand-400" x-text="item.time"></span>
                                </span>
                            </a>
                        </template>
                        <div x-show="loaded && items.length === 0" class="px-3 py-6 text-center text-sm text-muted">
                            Belum ada pengingat. Atur pengingat di setiap kegiatan ya ⏰
                        </div>
                    </div>
                </div>

                {{-- Menu akun --}}
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Menu akun"
                            class="flex size-11 items-center justify-center rounded-2xl hover:bg-brand-50">
                        <span class="flex size-9 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-sm font-black text-white ring-2 ring-brand-100">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user?->name ?? '?', 0, 1)) }}
                        </span>
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right
                         class="absolute top-12 right-0 z-40 w-60 rounded-3xl border border-brand-100 bg-white p-2 shadow-pop">
                        <div class="px-3 py-2">
                            <p class="truncate font-extrabold">{{ $user?->name }}</p>
                            <p class="truncate text-sm text-muted">{{ $user?->email }}</p>
                        </div>
                        <a href="{{ route('account.edit') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 font-semibold hover:bg-brand-50">
                            <x-icon name="user" class="size-5 text-brand-500" /> Akun & pengingat
                        </a>
                        @if ($isAdmin)
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 font-semibold hover:bg-brand-50">
                                <x-icon name="shield" class="size-5 text-brand-500" /> Panel admin
                            </a>
                            <a href="{{ route('portal') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 font-semibold hover:bg-brand-50">
                                <x-icon name="heart" class="size-5 text-brand-500" /> Ganti menu
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 font-semibold text-rose-600 hover:bg-rose-50">
                                <x-icon name="logout" class="size-5" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main id="konten" class="mx-auto w-full max-w-3xl px-4 pt-4 pb-32 sm:px-6">
        @yield('content')

        <footer class="mt-12 text-center text-xs text-muted">
            <p class="flex items-center justify-center gap-1">
                Dibuat dengan <x-heart class="size-3.5 text-brand-500" /> untuk perjalanan terbaik
            </p>
            <p class="mt-1">&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
        </footer>
    </main>

    @unless (trim($__env->yieldContent('hide_nav')) === '1')
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-brand-100 bg-white/95 backdrop-blur-md safe-bottom" aria-label="Navigasi utama">
            <div class="mx-auto grid h-16 max-w-md grid-cols-3 items-center px-6">
                <a href="{{ route('trips.index') }}" class="flex flex-col items-center gap-0.5 text-xs font-bold {{ request()->routeIs('trips.index', 'trips.show', 'trips.edit') ? 'text-brand-600' : 'text-muted' }}">
                    <x-icon name="suitcase" class="size-6" /> Trip
                </a>
                <a href="{{ route('trips.create') }}" class="mx-auto -mt-8 flex size-16 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-white shadow-pop ring-4 ring-white transition active:scale-95"
                   aria-label="Buat trip baru">
                    <x-icon name="plus" class="size-8" :stroke="2.5" />
                </a>
                <a href="{{ route('account.edit') }}" class="flex flex-col items-center gap-0.5 text-xs font-bold {{ request()->routeIs('account.edit') ? 'text-brand-600' : 'text-muted' }}">
                    <x-icon name="user" class="size-6" /> Akun
                </a>
            </div>
        </nav>
    @endunless
@endsection
