{{-- Layout halaman masuk / daftar / lupa password. --}}
@extends('layouts.base')

@section('body')
    <main id="konten" class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-10"
          style="padding-top: calc(env(safe-area-inset-top) + 2.5rem); padding-bottom: calc(env(safe-area-inset-bottom) + 2rem)">
        {{-- Hati melayang dekoratif --}}
        <x-heart class="pointer-events-none absolute top-[12%] left-[8%] size-8 animate-float text-brand-200" />
        <x-heart class="pointer-events-none absolute top-[22%] right-[10%] size-5 animate-float text-brand-300 [animation-delay:1.5s]" />
        <x-heart class="pointer-events-none absolute bottom-[14%] left-[14%] size-4 animate-float text-brand-300 [animation-delay:3s]" />
        <x-heart class="pointer-events-none absolute right-[16%] bottom-[20%] size-10 animate-float text-brand-100 [animation-delay:2s]" />

        <a href="{{ route('home') }}" class="relative mb-6 flex flex-col items-center gap-3" aria-label="{{ $brand['name'] }} — beranda">
            <img src="{{ $brand['logo_url'] }}" alt="" width="72" height="72" class="size-18 rounded-3xl shadow-pop" />
            <span class="text-2xl font-black tracking-tight text-brand-900">Itenerary <span class="text-brand-600">Tata</span></span>
        </a>

        <div class="card relative w-full max-w-md p-6 sm:p-8">
            @yield('content')
        </div>

        @yield('below')

        <footer class="relative mt-8 text-center text-xs text-muted">
            &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
        </footer>
    </main>
@endsection
