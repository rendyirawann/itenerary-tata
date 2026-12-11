{{--
    Input lokasi: ketik manual ATAU pilih saran tempat (gaya Google Maps).
        <x-place-input model="form.from" recent-js="recentPlaces" placeholder="Mis. Bandara Komodo" />
    Nilai model: { name, address, lat, lng, place_id } atau null.
--}}
@props(['model', 'recentJs' => '[]', 'placeholder' => 'Cari atau ketik nama tempat', 'id' => null, 'maxlength' => 255, 'invalid' => false])

<div x-data="placeInput({ recent: {{ $recentJs }} })" x-modelable="value" x-model="{{ $model }}"
     @click.outside="close()" @keydown.escape.stop="close()" {{ $attributes->merge(['class' => 'relative']) }}>
    <div class="relative">
        <x-icon name="map-pin" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-brand-400" />
        <input x-ref="input" type="text" x-model="query" @input="onInput()" @focus="open = true"
               @keydown.enter.prevent="useTyped()" @if ($id) id="{{ $id }}" @endif
               maxlength="{{ $maxlength }}" class="input pr-11 pl-11 {{ $invalid ? 'is-invalid' : '' }}" placeholder="{{ $placeholder }}"
               autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="done" />
        <button type="button" x-show="query" x-cloak @click="clear()"
                class="absolute top-1/2 right-1.5 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-xl text-brand-400 hover:bg-brand-50"
                aria-label="Kosongkan lokasi">
            <x-icon name="x" class="size-4" />
        </button>
    </div>

    <p x-show="linked && !open" x-cloak class="mt-1.5 flex min-w-0 items-center gap-1 text-xs font-bold text-emerald-600">
        <x-icon name="check" class="size-3.5" /> <span class="shrink-0 whitespace-nowrap">Terhubung ke peta</span>
        <span class="min-w-0 truncate font-semibold text-muted" x-show="value?.address" x-text="'· ' + (value?.address || '')"></span>
    </p>

    <div x-show="open && (loading || results.length || recentMatches.length || query.trim().length >= 2)" x-cloak
         class="mt-2 overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-pop">
        <ul class="max-h-72 overflow-y-auto overscroll-contain p-1">
            <template x-if="recentMatches.length && !results.length">
                <li class="px-3 pt-2 pb-1 text-[11px] font-extrabold tracking-widest text-brand-400 uppercase">Pernah dipakai</li>
            </template>
            <template x-for="place in (results.length ? [] : recentMatches)" :key="'r-' + place.name">
                <li>
                    <button type="button" class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-brand-50"
                            @click="value = { ...place }; query = place.name; close()">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-500">
                            <x-icon name="clock" class="size-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold" x-text="place.name"></span>
                            <span class="block truncate text-xs text-muted" x-show="place.address" x-text="place.address"></span>
                        </span>
                    </button>
                </li>
            </template>

            <template x-for="item in results" :key="item.id">
                <li>
                    <button type="button" class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-brand-50" @click="pick(item)">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-500">
                            <x-icon name="map-pin" class="size-4" />
                        </span>
                        <span class="min-w-0">
                            {{-- Bagian yang cocok dengan ketikan dibuat tebal, seperti saran Google Maps. --}}
                            <span class="block truncate font-medium"><span x-text="highlight(item.name)[0]"></span><span class="font-extrabold text-brand-950" x-text="highlight(item.name)[1]"></span><span x-text="highlight(item.name)[2]"></span></span>
                            <span class="block truncate text-xs text-muted" x-show="item.address" x-text="item.address"></span>
                        </span>
                    </button>
                </li>
            </template>

            <li x-show="loading" class="flex items-center gap-2 px-3 py-3 text-sm text-muted">
                <span class="size-4 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"></span> Mencari tempat…
            </li>

            <li x-show="query.trim().length >= 1">
                <button type="button" class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left text-brand-700 hover:bg-brand-50" @click="useTyped()">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-brand-100">
                        <x-icon name="pencil" class="size-4" />
                    </span>
                    <span class="min-w-0 truncate font-bold">Pakai “<span x-text="query.trim()"></span>” (ketik manual)</span>
                </button>
            </li>
        </ul>
        <p class="border-t border-brand-50 px-3 py-1.5 text-right text-[10px] text-muted" x-show="provider !== 'none'">
            <span x-show="provider === 'google'">Hasil pencarian oleh Google</span>
            <span x-show="provider === 'photon'">Data peta © OpenStreetMap contributors</span>
        </p>
    </div>
</div>
