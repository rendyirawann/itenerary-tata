<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.seo')

    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="csrf-refresh-url" content="{{ route('session.token') }}" />
    @auth
        <meta name="app-auth" content="1" />
    @endauth
    <meta name="maps-config" content="{{ json_encode([
        'provider' => config('itinerary.maps.provider'),
        'googleKey' => config('itinerary.maps.provider') === 'google' ? config('itinerary.maps.google_key') : null,
        'photonUrl' => config('itinerary.maps.photon_url'),
        'language' => config('itinerary.maps.language'),
        'region' => config('itinerary.maps.region'),
    ]) }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-hearts @yield('body_class')">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:font-bold focus:text-brand-700 focus:shadow-pop">
        Lewati ke konten
    </a>

    @yield('body')

    {{-- Toast --}}
    <div class="pointer-events-none fixed inset-x-0 top-0 z-[70] flex flex-col items-center gap-2 px-4"
         style="padding-top: calc(env(safe-area-inset-top) + 0.75rem)" x-data aria-live="polite">
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div x-transition.opacity class="pointer-events-auto flex w-full max-w-sm animate-pop items-start gap-3 rounded-2xl px-4 py-3 text-[15px] font-bold shadow-pop"
                 :class="{
                    'bg-brand-600 text-white': toast.type === 'success',
                    'bg-white text-rose-700 ring-1 ring-rose-200': toast.type === 'error',
                    'bg-white text-brand-800 ring-2 ring-brand-300': toast.type === 'reminder',
                 }"
                 @click="$store.toast.remove(toast.id)" role="status">
                <span x-text="toast.type === 'error' ? '⚠️' : (toast.type === 'reminder' ? '⏰' : '💗')"></span>
                <span class="flex-1" x-text="toast.message"></span>
            </div>
        </template>
    </div>

    {{-- Dialog konfirmasi --}}
    <div x-data x-show="$store.confirm.open" x-cloak class="relative z-[80]" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
        <div class="sheet-backdrop z-[80]" @click="$store.confirm.answer(false)" x-show="$store.confirm.open" x-transition.opacity></div>
        <div class="fixed inset-0 z-[81] flex items-end justify-center p-4 sm:items-center" @keydown.escape.window="$store.confirm.open && $store.confirm.answer(false)">
            <div class="w-full max-w-sm animate-sheet rounded-4xl bg-white p-6 text-center shadow-2xl"
                 style="margin-bottom: env(safe-area-inset-bottom)">
                <div class="mx-auto mb-3 flex size-14 items-center justify-center rounded-full text-2xl"
                     :class="$store.confirm.danger ? 'bg-rose-50' : 'bg-brand-50'"
                     x-text="$store.confirm.danger ? '🗑️' : '💭'"></div>
                <h2 id="confirm-title" class="text-lg font-extrabold text-ink" x-text="$store.confirm.title"></h2>
                <p class="mt-1 text-[15px] text-muted" x-text="$store.confirm.message"></p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" class="btn-soft" @click="$store.confirm.answer(false)">Batal</button>
                    <button type="button" :class="$store.confirm.danger ? 'btn bg-rose-600 text-white hover:bg-rose-700' : 'btn-primary'"
                            @click="$store.confirm.answer(true)" x-text="$store.confirm.confirmLabel"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Sesi kedaluwarsa (419) --}}
    <div x-data x-show="$store.session.expired" x-cloak class="fixed inset-0 z-[90] flex items-center justify-center bg-brand-950/40 p-6" role="alertdialog" aria-modal="true">
        <div class="w-full max-w-sm rounded-4xl bg-white p-6 text-center shadow-2xl">
            <div class="mb-2 text-4xl">⏳</div>
            <h2 class="text-lg font-extrabold">Halaman sudah terlalu lama dibuka</h2>
            <p class="mt-1 text-[15px] text-muted">Muat ulang halaman ya, lalu coba lagi. Data yang sudah tersimpan aman kok.</p>
            <button type="button" class="btn-primary mt-5 w-full" @click="window.location.reload()">
                <x-icon name="refresh" class="size-5" /> Muat ulang
            </button>
        </div>
    </div>

    <x-flash />
    @stack('scripts')
    @include('partials._rt')

    {{--
        Jaring pengaman: bila skrip gagal dimuat (mis. sinyal lemah) halaman tidak
        dibiarkan kosong. Gaya inline agar tetap rapi walau CSS juga gagal dimuat.
    --}}
    <div id="app-gagal" hidden role="alert"
         style="position:fixed;left:16px;right:16px;bottom:calc(16px + env(safe-area-inset-bottom));z-index:95;max-width:24rem;margin:0 auto;padding:16px;border-radius:24px;background:#fff;text-align:center;box-shadow:0 12px 40px rgba(219,39,119,.25);font-family:system-ui,-apple-system,sans-serif;color:#3b1029">
        <p style="margin:0;font-weight:800">Halaman belum termuat sempurna 🥺</p>
        <p style="margin:4px 0 12px;font-size:14px;color:#8a5a73">Mungkin sinyalnya lagi lemah. Coba muat ulang ya.</p>
        <button type="button" onclick="location.reload()"
                style="width:100%;min-height:48px;border:0;border-radius:16px;background:#db2777;color:#fff;font-size:16px;font-weight:800">
            Muat ulang
        </button>
    </div>
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (!document.documentElement.hasAttribute('data-app-ready')) {
                    document.getElementById('app-gagal').hidden = false;
                }
            }, 4000);
        });
    </script>
</body>
</html>
