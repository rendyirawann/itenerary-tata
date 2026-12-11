{{--
    Dropdown yang bisa dicari — dipakai untuk SEMUA pilihan.

    Mode Alpine (di dalam komponen lain):
        <x-select model="form.category" options-js="options.activityCategories" />
    Mode form biasa (POST):
        <x-select name="timezone" :options="$opsi" :value="old('timezone', $trip->timezone)" />

    Panel daftar tampil di dalam alur halaman (bukan melayang) agar tidak
    terpotong di bottom sheet & aman di Safari iOS.
--}}
@props([
    'model' => null,
    'name' => null,
    'options' => [],
    'optionsJs' => null,
    'value' => null,
    'placeholder' => 'Pilih…',
    'search' => 'Cari…',
    'id' => null,
    'invalid' => false,
])

@php
    $optionsExpr = $optionsJs ?? \Illuminate\Support\Js::from(array_values($options));
    $config = \Illuminate\Support\Js::from(['value' => $value, 'placeholder' => $placeholder, 'search' => $search]);
@endphp

<div x-data="combobox({ ...{{ $config }}, options: {{ $optionsExpr }} })"
     x-modelable="value" @if ($model) x-model="{{ $model }}" @endif
     @keydown.escape.stop="open = false" @click.outside="open = false"
     {{ $attributes->merge(['class' => 'relative']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value ?? ''" />
    @endif

    <button type="button" x-ref="button" @if ($id) id="{{ $id }}" @endif
            class="input flex items-center gap-2 text-left {{ $invalid ? 'is-invalid' : '' }}"
            :class="open && 'border-brand-500 ring-4 ring-brand-100'"
            @click="toggle()" @keydown.down.prevent="open = true"
            aria-haspopup="listbox" :aria-expanded="open.toString()">
        <template x-if="selected">
            <span class="flex min-w-0 flex-1 items-center gap-2">
                <span x-show="selected.emoji" x-text="selected.emoji" class="text-lg leading-none"></span>
                <span class="truncate font-semibold" x-text="selected.label"></span>
            </span>
        </template>
        <span x-show="!selected" class="flex-1 truncate text-brand-300" x-text="placeholder"></span>
        <x-icon name="chevron-down" class="size-5 text-brand-400 transition" ::class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="mt-2 overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-pop">
        <div class="border-b border-brand-50 p-2">
            <label class="relative block">
                <span class="sr-only">Cari pilihan</span>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-brand-300" />
                <input x-ref="search" x-model="query" type="search" autocomplete="off" enterkeyhint="search"
                       class="w-full rounded-xl bg-brand-50/70 py-2.5 pr-3 pl-9 text-base outline-none placeholder:text-brand-300 focus:bg-brand-50"
                       :placeholder="searchPlaceholder"
                       @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="enter()" />
            </label>
        </div>
        <ul x-ref="list" role="listbox" class="max-h-64 overflow-y-auto overscroll-contain p-1">
            <template x-for="(option, index) in filtered" :key="String(option.value)">
                <li role="option" :data-index="index" :aria-selected="isSelected(option).toString()"
                    @click="choose(option)" @mousemove="active = index"
                    class="flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5"
                    :class="index === active ? 'bg-brand-50' : ''">
                    <span x-show="option.emoji" x-text="option.emoji" class="w-6 text-center text-lg leading-none"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold" :class="isSelected(option) && 'text-brand-700'" x-text="option.label"></span>
                        <span x-show="option.hint" class="block truncate text-xs text-muted" x-text="option.hint"></span>
                    </span>
                    <x-icon name="check" class="size-5 text-brand-600" x-show="isSelected(option)" />
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-5 text-center text-sm text-muted">Tidak ada yang cocok 🥲</li>
        </ul>
    </div>
</div>
