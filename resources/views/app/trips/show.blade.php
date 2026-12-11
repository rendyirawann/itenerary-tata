@extends('layouts.app')

@section('title', $trip->title)
@section('back', route('trips.index'))

@php
    $id = '__ID__';
    $config = [
        'trip' => $payload,
        'options' => $options,
        'initialDay' => $initialDay,
        'urls' => [
            'data' => route('trips.data', $trip),
            'update' => route('trips.update', $trip),
            'days' => route('trips.days.store', $trip),
            'day' => route('trips.days.update', [$trip, $id]),
            'activities' => route('trips.activities.store', $trip),
            'activity' => route('trips.activities.update', [$trip, $id]),
            'toggle' => route('trips.activities.toggle', [$trip, $id]),
            'expenses' => route('trips.expenses.store', $trip),
            'expense' => route('trips.expenses.update', [$trip, $id]),
            'members' => route('trips.members.store', $trip),
            'member' => route('trips.members.destroy', [$trip, $id]),
        ],
    ];
    $timezoneLabel = \Illuminate\Support\Str::before(config('itinerary.timezones.' . $trip->timezone, $trip->timezone), ' — ');
@endphp

@section('content')
    <script type="application/json" id="trip-config">@json($config)</script>

    <div x-data="tripPage(JSON.parse(document.getElementById('trip-config').textContent))" class="relative">

        {{-- ============================================================ --}}
        {{-- Header trip                                                   --}}
        {{-- ============================================================ --}}
        <section class="card overflow-hidden">
            <div class="relative bg-linear-to-br from-brand-400 via-brand-500 to-brand-700 px-5 pt-5 pb-6 text-white">
                <x-heart class="pointer-events-none absolute top-3 right-16 size-6 text-white/25" />
                <x-heart class="pointer-events-none absolute right-6 bottom-4 size-10 text-white/15" />
                <div class="flex items-start gap-4">
                    <span class="flex size-16 shrink-0 items-center justify-center rounded-3xl bg-white/20 text-4xl ring-1 ring-white/30" x-text="trip.cover_emoji || '🧳'"></span>
                    <div class="min-w-0 flex-1">
                        <h1 class="text-2xl leading-tight font-black break-words" x-text="trip.title">{{ $trip->title }}</h1>
                        <p class="mt-1 flex items-center gap-1 text-sm font-semibold text-white/90" x-show="trip.destination">
                            <x-icon name="map-pin" class="size-4" /> <span class="truncate" x-text="trip.destination"></span>
                        </p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm font-semibold text-white/90">
                            <span x-show="dateRange" class="flex items-center gap-1"><x-icon name="calendar" class="size-4" /> <span x-text="dateRange"></span></span>
                            <span x-show="trip.days.length" x-text="'· ' + trip.days.length + ' hari'"></span>
                            <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-extrabold">{{ $timezoneLabel }}</span>
                        </p>
                    </div>
                    <button type="button" class="-mt-1 -mr-2 inline-flex size-11 items-center justify-center rounded-2xl text-white hover:bg-white/15" @click="open('menu')" aria-label="Menu trip">
                        <x-icon name="more" class="size-6" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 divide-x divide-brand-100">
                <button type="button" class="p-4 text-left hover:bg-brand-50/60" @click="tab = 'schedule'">
                    <p class="text-xs font-bold text-muted">Checklist</p>
                    <p class="mt-0.5 text-lg font-black"><span x-text="summary.activities_done"></span><span class="text-brand-300">/<span x-text="summary.activities_total"></span></span></p>
                    <div class="progress mt-2"><span :style="`width: ${percent(summary.activities_done, summary.activities_total)}%`"></span></div>
                </button>
                <button type="button" class="p-4 text-left hover:bg-brand-50/60" @click="tab = 'budget'">
                    <p class="text-xs font-bold text-muted">Sisa budget</p>
                    <p class="mt-0.5 truncate text-lg font-black" :class="summary.budget > 0 && summary.remaining < 0 ? 'text-rose-600' : (summary.budget > 0 ? '' : 'text-brand-600')"
                       x-text="summary.budget > 0 ? rupiah(summary.remaining) : 'Atur budget'"></p>
                    <div class="progress mt-2">
                        <span :style="`width: ${percent(summary.spent, summary.budget)}%`" :class="summary.budget > 0 && summary.remaining < 0 && '!from-rose-400 !to-rose-600'"></span>
                    </div>
                </button>
            </div>
        </section>

        {{-- Tab --}}
        <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-20 -mx-4 mt-4 bg-white/90 px-4 py-2 backdrop-blur-md sm:mx-0 sm:rounded-2xl sm:px-0">
            <div class="grid grid-cols-2 gap-1 rounded-2xl bg-brand-100/70 p-1" role="tablist">
                <button type="button" role="tab" class="rounded-xl py-2.5 text-[15px] font-extrabold transition" :aria-selected="(tab === 'schedule').toString()"
                        :class="tab === 'schedule' ? 'bg-white text-brand-700 shadow-soft' : 'text-brand-900/60'" @click="tab = 'schedule'">🗓️ Jadwal</button>
                <button type="button" role="tab" class="rounded-xl py-2.5 text-[15px] font-extrabold transition" :aria-selected="(tab === 'budget').toString()"
                        :class="tab === 'budget' ? 'bg-white text-brand-700 shadow-soft' : 'text-brand-900/60'" @click="tab = 'budget'">💰 Budget</button>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- Tab jadwal                                                    --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'schedule'" aria-label="Jadwal per hari">
            {{-- Pilihan hari --}}
            <div x-ref="chips" class="-mx-4 flex gap-2 overflow-x-auto px-4 pt-2 pb-3 scrollbar-none">
                <template x-for="d in trip.days" :key="d.id">
                    <button type="button" @click="selectDay(d.id)" :data-active="(d.id === dayId).toString()"
                            class="flex min-w-[5.5rem] shrink-0 flex-col items-center rounded-2xl px-3 py-2 ring-1 transition"
                            :class="d.id === dayId ? 'bg-brand-600 text-white shadow-pop ring-brand-600' : 'bg-white text-ink ring-brand-100'">
                        <span class="text-sm font-black" x-text="'Day ' + d.position"></span>
                        <span class="max-w-[8.5rem] truncate text-[11px] font-semibold opacity-80" x-text="d.date_label || d.title || '—'"></span>
                        <span class="mt-1 h-1 w-8 overflow-hidden rounded-full" :class="d.id === dayId ? 'bg-white/30' : 'bg-brand-100'">
                            <span class="block h-full rounded-full" :class="d.id === dayId ? 'bg-white' : 'bg-brand-500'" :style="`width: ${dayStats(d).percent}%`"></span>
                        </span>
                    </button>
                </template>
                <button type="button" x-show="trip.can.update" @click="addDay()" :disabled="busy"
                        class="flex min-w-[5.5rem] shrink-0 flex-col items-center justify-center rounded-2xl border-2 border-dashed border-brand-200 px-3 py-2 text-brand-600">
                    <x-icon name="plus" class="size-5" /> <span class="text-[11px] font-extrabold">Tambah hari</span>
                </button>
            </div>

            <template x-if="day">
                <div>
                    {{-- Judul hari --}}
                    <div class="mb-3 flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="eyebrow" x-text="'Day ' + day.position + (day.date_label ? ' · ' + day.date_label : '')"></p>
                            <h2 class="mt-0.5 text-xl font-black text-brand-950" x-text="day.title || 'Rencana hari ini'"></h2>
                            <p class="mt-1 text-sm whitespace-pre-line text-muted" x-show="day.notes" x-text="day.notes"></p>
                        </div>
                        <a :href="dayRoute(day)" target="_blank" rel="noopener" x-show="dayRoute(day)" class="btn-soft !min-h-10 !px-3 text-sm" title="Rute seharian di Google Maps">
                            <x-icon name="route" class="size-4" /> Rute
                        </a>
                        <button type="button" x-show="trip.can.update" class="btn-icon !size-10" @click="editDay(day)" aria-label="Ubah hari">
                            <x-icon name="pencil" class="size-4" />
                        </button>
                        <button type="button" x-show="trip.can.update && trip.days.length > 1" class="btn-icon !size-10 text-rose-600 hover:bg-rose-50"
                                @click="deleteDay(day)" :aria-label="'Hapus Day ' + day.position">
                            <x-icon name="trash" class="size-4" />
                        </button>
                    </div>

                    <div class="mb-4 flex items-center gap-3" x-show="day.activities.length">
                        <div class="progress flex-1"><span :style="`width: ${dayStats(day).percent}%`"></span></div>
                        <span class="text-sm font-extrabold text-brand-700" x-text="dayStats(day).done + '/' + dayStats(day).total + ' selesai'"></span>
                    </div>

                    {{-- Daftar kegiatan --}}
                    <ol class="relative space-y-3">
                        <template x-for="(a, index) in day.activities" :key="a.id">
                            <li class="relative pl-12">
                                {{-- garis timeline --}}
                                <span class="absolute top-12 bottom-[-0.75rem] left-[1.3rem] w-0.5 bg-brand-100" x-show="index < day.activities.length - 1"></span>

                                <button type="button" @click="toggleDone(a)" :aria-pressed="a.is_done.toString()"
                                        :aria-label="(a.is_done ? 'Batalkan centang ' : 'Centang selesai ') + a.title"
                                        class="absolute top-3 left-0 flex size-11 items-center justify-center rounded-full transition active:scale-90">
                                    <span class="flex size-8 items-center justify-center rounded-full transition"
                                          :class="a.is_done ? 'bg-brand-600 text-white shadow-pop animate-pop' : 'border-2 border-brand-300 bg-white'">
                                        <x-icon name="check" class="size-4.5" :stroke="3" x-show="a.is_done" />
                                    </span>
                                </button>

                                <article class="card overflow-hidden transition" :class="a.is_done && 'bg-brand-50/40'">
                                    <button type="button" class="block w-full p-4 text-left" @click="expanded = expanded === a.id ? null : a.id" :aria-expanded="(expanded === a.id).toString()">
                                        <div class="flex items-center gap-2 text-sm font-extrabold text-brand-600">
                                            <x-icon name="clock" class="size-4" />
                                            <span class="tabular-nums" x-text="timeRange(a.start_time, a.end_time) || 'Jam fleksibel'"></span>
                                            <span class="chip ml-auto !bg-white ring-1 ring-brand-100" x-text="a.category_emoji + ' ' + a.category_label"></span>
                                        </div>
                                        <h3 class="mt-1.5 text-[17px] leading-snug font-extrabold" :class="a.is_done && 'text-muted line-through decoration-brand-300'" x-text="a.title"></h3>

                                        <p class="mt-1.5 flex items-start gap-1.5 text-sm text-muted" x-show="a.from || a.to">
                                            <x-icon name="map-pin" class="mt-0.5 size-4 text-brand-400" />
                                            <span class="min-w-0">
                                                <span x-text="a.from?.name || ''"></span>
                                                <span x-show="a.from && a.to" class="font-black text-brand-400"> → </span>
                                                <span x-text="a.to?.name || ''"></span>
                                            </span>
                                        </p>

                                        <div class="mt-2.5 flex flex-wrap gap-1.5" x-show="a.estimated_cost || a.spent || a.reminder_label">
                                            <span class="chip" x-show="a.estimated_cost" x-text="'Estimasi ' + rupiahShort(a.estimated_cost)"></span>
                                            <span class="chip" :class="a.estimated_cost && a.spent > a.estimated_cost ? '!bg-rose-50 !text-rose-700' : '!bg-emerald-50 !text-emerald-700'"
                                                  x-show="a.spent" x-text="'Keluar ' + rupiahShort(a.spent)"></span>
                                            <span class="chip !bg-amber-50 !text-amber-700" x-show="a.reminder_label && !a.is_done" x-text="'⏰ ' + a.reminder_label"></span>
                                        </div>
                                    </button>

                                    {{-- Detail --}}
                                    <div x-show="expanded === a.id" x-transition.opacity.duration.200ms x-cloak class="border-t border-brand-50 bg-brand-50/30 px-4 pt-3 pb-4">
                                        <template x-if="a.from?.address || a.to?.address">
                                            <div class="mb-3 space-y-1 text-xs text-muted">
                                                <p x-show="a.from?.address"><span class="font-bold text-brand-700">Dari:</span> <span x-text="a.from?.address"></span></p>
                                                <p x-show="a.to?.address"><span class="font-bold text-brand-700">Ke:</span> <span x-text="a.to?.address"></span></p>
                                            </div>
                                        </template>

                                        <p class="mb-3 rounded-2xl bg-white p-3 text-sm whitespace-pre-line ring-1 ring-brand-100" x-show="a.notes" x-text="a.notes"></p>

                                        <div class="mb-3">
                                            <div class="mb-1.5 flex items-center justify-between">
                                                <p class="text-sm font-extrabold text-brand-900">🧾 Pengeluaran</p>
                                                <button type="button" class="-my-2 -mr-2 inline-flex min-h-10 items-center rounded-xl px-2.5 text-sm font-extrabold text-brand-600 hover:bg-brand-50" @click="newExpense(a)" x-show="trip.can.update">+ Catat</button>
                                            </div>
                                            <template x-for="e in a.expenses" :key="e.id">
                                                <div class="flex items-center gap-1">
                                                    <button type="button" class="flex min-w-0 flex-1 items-center gap-2 rounded-xl px-2 py-2 text-left text-sm hover:bg-white" @click="editExpense(e)">
                                                        <span x-text="e.category_emoji"></span>
                                                        <span class="min-w-0 flex-1 truncate font-semibold" x-text="e.title"></span>
                                                        <span class="font-extrabold tabular-nums" x-text="rupiah(e.amount)"></span>
                                                    </button>
                                                    <button type="button" class="btn-icon !size-9 shrink-0 text-rose-600 hover:bg-rose-50" x-show="trip.can.update"
                                                            @click="deleteExpense(e)" :aria-label="'Hapus pengeluaran ' + e.title">
                                                        <x-icon name="trash" class="size-4" />
                                                    </button>
                                                </div>
                                            </template>
                                            <p class="px-2 text-sm text-muted" x-show="!a.expenses.length">Belum ada pengeluaran.</p>
                                            <div class="mt-1 flex justify-between border-t border-dashed border-brand-200 px-2 pt-2 text-sm" x-show="a.expenses.length || a.estimated_cost">
                                                <span class="text-muted">Total / estimasi</span>
                                                <span class="font-extrabold tabular-nums"><span x-text="rupiah(a.spent)"></span><span class="text-muted" x-show="a.estimated_cost" x-text="' / ' + rupiahShort(a.estimated_cost)"></span></span>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-3 gap-2">
                                            <a :href="activityRoute(a)" target="_blank" rel="noopener" class="btn-soft !px-2 text-sm" x-show="activityRoute(a)">
                                                <x-icon name="navigation" class="size-4" /> Maps
                                            </a>
                                            <button type="button" class="btn-soft !px-2 text-sm" @click="editActivity(a)" x-show="trip.can.update">
                                                <x-icon name="pencil" class="size-4" /> Ubah
                                            </button>
                                            <button type="button" class="btn-danger !px-2 text-sm" @click="deleteActivity(a)" x-show="trip.can.update">
                                                <x-icon name="trash" class="size-4" /> Hapus
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            </li>
                        </template>
                    </ol>

                    <div x-show="!day.activities.length" class="card px-6 py-10 text-center">
                        <div class="text-4xl">🗺️</div>
                        <p class="mt-3 font-extrabold">Belum ada kegiatan di Day <span x-text="day.position"></span></p>
                        <p class="mt-1 text-sm text-muted">Tambahkan jadwal dari pagi sampai malam, sebanyak apa pun.</p>
                        <button type="button" class="btn-primary mt-5" @click="newActivity()" x-show="trip.can.update"><x-icon name="plus" /> Tambah kegiatan</button>
                    </div>

                    <button type="button" class="btn-soft mt-4 w-full border-2 border-dashed border-brand-200" @click="newActivity()" x-show="day.activities.length && trip.can.update">
                        <x-icon name="plus" /> Tambah kegiatan di Day <span x-text="day.position"></span>
                    </button>
                </div>
            </template>

            <div x-show="!trip.days.length" class="card px-6 py-10 text-center">
                <div class="text-4xl">📅</div>
                <p class="mt-3 font-extrabold">Belum ada hari</p>
                <button type="button" class="btn-primary mt-4" @click="addDay()" x-show="trip.can.update"><x-icon name="plus" /> Tambah Day 1</button>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Tab budget                                                    --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'budget'" x-cloak aria-label="Budget dan pengeluaran" class="space-y-4 pt-2">
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-muted">Budget trip</p>
                        <p class="text-3xl font-black tracking-tight" x-text="rupiah(summary.budget)"></p>
                    </div>
                    <button type="button" class="btn-soft !min-h-10 !px-3 text-sm" @click="editBudget()" x-show="trip.can.update">
                        <x-icon name="pencil" class="size-4" /> Atur
                    </button>
                </div>

                <div class="progress mt-4 !h-3"><span :style="`width: ${percent(summary.spent, summary.budget)}%`" :class="summary.budget > 0 && summary.remaining < 0 && '!from-rose-400 !to-rose-600'"></span></div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-2xl bg-brand-50 p-3">
                        <dt class="font-bold text-muted">Sudah keluar</dt>
                        <dd class="mt-0.5 text-lg font-black" x-text="rupiah(summary.spent)"></dd>
                    </div>
                    <div class="rounded-2xl p-3" :class="summary.budget <= 0 ? 'bg-brand-50' : (summary.remaining < 0 ? 'bg-rose-50' : 'bg-emerald-50')">
                        <dt class="font-bold text-muted">Sisa budget</dt>
                        <dd class="mt-0.5 text-lg font-black" :class="summary.budget <= 0 ? 'text-brand-400' : (summary.remaining < 0 ? 'text-rose-600' : 'text-emerald-700')"
                            x-text="summary.budget > 0 ? rupiah(summary.remaining) : 'Belum diatur'"></dd>
                    </div>
                    <div class="col-span-2 rounded-2xl bg-white p-3 ring-1 ring-brand-100">
                        <dt class="font-bold text-muted">Total estimasi semua kegiatan</dt>
                        <dd class="mt-0.5 flex items-baseline justify-between gap-2">
                            <span class="text-lg font-black" x-text="rupiah(summary.estimated)"></span>
                            <span class="text-xs font-bold" :class="summary.remaining_after_plan < 0 ? 'text-rose-600' : 'text-emerald-700'"
                                  x-show="summary.budget > 0"
                                  x-text="summary.remaining_after_plan < 0 ? 'Lebih ' + rupiah(-summary.remaining_after_plan) + ' dari budget' : 'Aman, sisa ' + rupiah(summary.remaining_after_plan)"></span>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="card p-5" x-show="spentByCategory.length">
                <h2 class="mb-3 font-extrabold text-brand-900">Per kategori</h2>
                <ul class="space-y-3">
                    <template x-for="c in spentByCategory" :key="c.value">
                        <li>
                            <div class="flex justify-between text-sm font-bold">
                                <span x-text="c.emoji + ' ' + c.label"></span>
                                <span class="tabular-nums" x-text="rupiah(c.amount)"></span>
                            </div>
                            <div class="progress mt-1.5 !h-2"><span :style="`width: ${percent(c.amount, summary.spent)}%`"></span></div>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="card p-2">
                <div class="flex items-center justify-between px-3 pt-3 pb-2">
                    <h2 class="font-extrabold text-brand-900">Catatan pengeluaran</h2>
                    <span class="chip" x-text="allExpenses.length + ' catatan'"></span>
                </div>
                <template x-for="e in allExpenses" :key="e.id">
                    <div class="flex items-center gap-1 pr-1">
                        <button type="button" class="flex min-w-0 flex-1 items-center gap-3 rounded-2xl px-3 py-3 text-left hover:bg-brand-50" @click="editExpense(e)">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-xl" x-text="e.category_emoji"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold" x-text="e.title"></span>
                                <span class="block truncate text-xs text-muted" x-text="e.activity ? e.activity.title : 'Pengeluaran umum'"></span>
                            </span>
                            <span class="font-extrabold tabular-nums" x-text="rupiah(e.amount)"></span>
                        </button>
                        <button type="button" class="btn-icon !size-10 shrink-0 text-rose-600 hover:bg-rose-50" x-show="trip.can.update"
                                @click="deleteExpense(e)" :aria-label="'Hapus pengeluaran ' + e.title">
                            <x-icon name="trash" class="size-4" />
                        </button>
                    </div>
                </template>
                <p class="px-3 pb-4 text-sm text-muted" x-show="!allExpenses.length">Belum ada pengeluaran yang dicatat.</p>
            </div>
        </section>

        {{-- Tombol tambah melayang --}}
        <button type="button" x-show="trip.can.update && !sheet && (tab === 'budget' || day?.activities.length)" x-transition.scale
                @click="tab === 'budget' ? newExpense() : newActivity()"
                class="fixed right-4 z-20 flex h-14 items-center gap-2 rounded-full bg-brand-600 px-5 font-extrabold text-white shadow-pop transition active:scale-95 sm:right-[max(1rem,calc(50vw-23rem))]"
                style="bottom: calc(env(safe-area-inset-bottom) + 5.5rem)">
            <x-icon name="plus" class="size-6" :stroke="2.5" />
            <span x-text="tab === 'budget' ? 'Pengeluaran' : 'Kegiatan'"></span>
        </button>

        {{-- ============================================================ --}}
        {{-- Bottom sheets                                                 --}}
        {{-- ============================================================ --}}
        <div x-show="sheet" x-cloak class="sheet-backdrop" @click="close()" x-transition.opacity></div>

        {{-- Kegiatan --}}
        <template x-if="sheet === 'activity'">
            <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-activity-title" @submit.prevent="saveActivity()" @keydown.escape="close()" novalidate>
                @include('app.trips._sheet-header', ['titleId' => 'sheet-activity-title', 'title' => "editing ? 'Ubah kegiatan' : 'Kegiatan baru'"])
                <div class="min-h-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain px-5 pb-4">
                    <div>
                        <label class="label" for="act-title">Nama kegiatan</label>
                        <input id="act-title" type="text" class="input" x-model="form.title" maxlength="160" placeholder="Mis. Snorkeling di Pink Beach"
                               :class="error('title') && 'is-invalid'" autocomplete="off" />
                        <p class="field-error" x-show="error('title')" x-text="error('title')"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label" for="act-start">Dari jam</label>
                            <input id="act-start" type="time" class="input" x-model="form.start_time" :class="error('start_time') && 'is-invalid'" />
                            <p class="field-error" x-show="error('start_time')" x-text="error('start_time')"></p>
                        </div>
                        <div>
                            <label class="label" for="act-end">Sampai jam</label>
                            <input id="act-end" type="time" class="input" x-model="form.end_time" :class="error('end_time') && 'is-invalid'" />
                            <p class="field-error" x-show="error('end_time')" x-text="error('end_time')"></p>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="act-from">Dari lokasi</label>
                        <x-place-input id="act-from" model="form.from" recent-js="recentPlaces" placeholder="Mis. Hotel Bintang Flores" />
                        <p class="field-error" x-show="error('from_name')" x-text="error('from_name')"></p>
                    </div>
                    <div>
                        <label class="label" for="act-to">Ke lokasi</label>
                        <x-place-input id="act-to" model="form.to" recent-js="recentPlaces" placeholder="Mis. Pulau Padar" />
                        <p class="field-error" x-show="error('to_name')" x-text="error('to_name')"></p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <span class="label">Kategori</span>
                            <x-select model="form.category" options-js="options.activityCategories" search="Cari kategori…" />
                            <p class="field-error" x-show="error('category')" x-text="error('category')"></p>
                        </div>
                        <div>
                            <span class="label">Hari</span>
                            <x-select model="form.trip_day_id" options-js="dayOptions" search="Cari hari…" />
                            <p class="field-error" x-show="error('trip_day_id')" x-text="error('trip_day_id')"></p>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="act-cost">Estimasi biaya <span class="font-semibold text-muted">(alokasi budget)</span></label>
                        <x-money-input id="act-cost" model="form.estimated_cost" :presets="[50000, 100000, 250000, 500000, 1000000]" />
                        <p class="field-error" x-show="error('estimated_cost')" x-text="error('estimated_cost')"></p>
                    </div>

                    <div>
                        <span class="label">Pengingat</span>
                        <x-select model="form.reminder_minutes" options-js="reminderOptions" search="Cari waktu pengingat…" />
                        <p class="mt-1.5 text-xs text-muted" x-show="form.reminder_minutes !== '' && form.reminder_minutes !== null && !form.start_time">Isi "Dari jam" agar pengingat bisa dijadwalkan.</p>
                        <p class="field-error" x-show="error('reminder_minutes')" x-text="error('reminder_minutes')"></p>
                    </div>

                    <div>
                        <label class="label" for="act-notes">Catatan</label>
                        <textarea id="act-notes" class="input" rows="3" x-model="form.notes" maxlength="2000" placeholder="Mis. bawa baju ganti, booking via WA…"></textarea>
                        <p class="field-error" x-show="error('notes')" x-text="error('notes')"></p>
                    </div>
                </div>
                @include('app.trips._sheet-footer', ['delete' => 'deleteActivity(activities.find(x => x.id === editing))'])
            </form>
        </template>

        {{-- Pengeluaran --}}
        <template x-if="sheet === 'expense'">
            <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-expense-title" @submit.prevent="saveExpense()" @keydown.escape="close()" novalidate>
                @include('app.trips._sheet-header', ['titleId' => 'sheet-expense-title', 'title' => "editing ? 'Ubah pengeluaran' : 'Catat pengeluaran'"])
                <div class="min-h-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain px-5 pb-4">
                    <div>
                        <label class="label" for="exp-amount">Nominal</label>
                        <x-money-input id="exp-amount" model="form.amount" />
                        <p class="field-error" x-show="error('amount')" x-text="error('amount')"></p>
                    </div>
                    <div>
                        <label class="label" for="exp-title">Keterangan</label>
                        <input id="exp-title" type="text" class="input" x-model="form.title" maxlength="160" placeholder="Mis. Tiket masuk Pulau Komodo"
                               :class="error('title') && 'is-invalid'" autocomplete="off" />
                        <p class="field-error" x-show="error('title')" x-text="error('title')"></p>
                    </div>
                    <div>
                        <span class="label">Kategori</span>
                        <x-select model="form.category" options-js="options.expenseCategories" search="Cari kategori…" />
                        <p class="field-error" x-show="error('category')" x-text="error('category')"></p>
                    </div>
                    <div>
                        <span class="label">Untuk kegiatan</span>
                        <x-select model="form.activity_id" options-js="activityOptions" search="Cari kegiatan…" />
                        <p class="field-error" x-show="error('activity_id')" x-text="error('activity_id')"></p>
                    </div>
                </div>
                @include('app.trips._sheet-footer', ['delete' => 'deleteExpense(allExpenses.find(x => x.id === editing))'])
            </form>
        </template>

        {{-- Hari --}}
        <template x-if="sheet === 'day'">
            <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-day-title" @submit.prevent="saveDay()" @keydown.escape="close()" novalidate>
                @include('app.trips._sheet-header', ['titleId' => 'sheet-day-title', 'title' => "'Ubah Day ' + (trip.days.find(d => d.id === editing)?.position ?? '')"])
                <div class="min-h-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain px-5 pb-4">
                    <div>
                        <label class="label" for="day-title">Judul hari</label>
                        <input id="day-title" type="text" class="input" x-model="form.title" maxlength="120" placeholder="Mis. Sailing Komodo hari pertama" autocomplete="off" />
                        <p class="field-error" x-show="error('title')" x-text="error('title')"></p>
                    </div>
                    <div>
                        <label class="label" for="day-notes">Catatan hari</label>
                        <textarea id="day-notes" class="input" rows="3" x-model="form.notes" maxlength="1000" placeholder="Mis. check-out jam 12, titip koper di resepsionis"></textarea>
                        <p class="field-error" x-show="error('notes')" x-text="error('notes')"></p>
                    </div>
                </div>
                @include('app.trips._sheet-footer', ['delete' => 'deleteDay(trip.days.find(d => d.id === editing))', 'deleteLabel' => 'Hapus hari'])
            </form>
        </template>

        {{-- Budget --}}
        <template x-if="sheet === 'budget'">
            <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-budget-title" @submit.prevent="saveBudget()" @keydown.escape="close()" novalidate>
                @include('app.trips._sheet-header', ['titleId' => 'sheet-budget-title', 'title' => "'Budget trip'"])
                <div class="min-h-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain px-5 pb-4">
                    <div>
                        <label class="label" for="budget-amount">Total budget</label>
                        <x-money-input id="budget-amount" model="form.budget" :presets="[1000000, 2500000, 5000000, 10000000, 15000000]" />
                        <p class="field-error" x-show="error('budget')" x-text="error('budget')"></p>
                        <p class="mt-2 text-sm text-muted">Estimasi semua kegiatan saat ini: <b x-text="rupiah(summary.estimated)"></b></p>
                    </div>
                </div>
                @include('app.trips._sheet-footer', ['delete' => null])
            </form>
        </template>

        {{-- Anggota --}}
        <template x-if="sheet === 'members'">
            <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-members-title" @keydown.escape="close()">
                @include('app.trips._sheet-header', ['titleId' => 'sheet-members-title', 'title' => "'Teman trip'"])
                <div class="min-h-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain px-5 pb-6">
                    <p class="text-sm text-muted">Teman trip bisa melihat & mengisi jadwal, centang, dan pengeluaran.</p>
                    <ul class="space-y-2">
                        <li class="flex items-center gap-3 rounded-2xl bg-brand-50 px-3 py-2.5">
                            <span class="flex size-9 items-center justify-center rounded-full bg-brand-600 font-black text-white" x-text="(trip.owner?.name || '?').charAt(0).toUpperCase()"></span>
                            <span class="flex-1 font-bold" x-text="trip.owner?.name"></span>
                            <span class="chip !bg-white">Pemilik</span>
                        </li>
                        <template x-for="m in trip.members" :key="m.id">
                            <li class="flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1 ring-brand-100">
                                <span class="flex size-9 items-center justify-center rounded-full bg-brand-200 font-black text-brand-800" x-text="m.name.charAt(0).toUpperCase()"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-bold" x-text="m.name"></span>
                                    <span class="block truncate text-xs text-muted" x-show="m.username" x-text="'@' + m.username"></span>
                                </span>
                                <button type="button" class="btn-icon !size-9 text-rose-600" x-show="trip.can.manage_members" @click="removeMember(m)" :aria-label="'Keluarkan ' + m.name">
                                    <x-icon name="x" class="size-4" />
                                </button>
                            </li>
                        </template>
                    </ul>
                    <form x-show="trip.can.manage_members" @submit.prevent="addMember()" class="space-y-2" novalidate>
                        <label class="label" for="member-identifier">Undang lewat email / username</label>
                        <div class="flex gap-2">
                            <input id="member-identifier" type="text" class="input" x-model="form.identifier" placeholder="email@contoh.com"
                                   autocomplete="off" autocapitalize="none" spellcheck="false" :class="error('identifier') && 'is-invalid'" />
                            <button type="submit" class="btn-primary shrink-0" :disabled="busy || !form.identifier">Undang</button>
                        </div>
                        <p class="field-error" x-show="error('identifier')" x-text="error('identifier')"></p>
                        <p class="text-xs text-muted">Teman harus sudah punya akun di {{ config('app.name') }}.</p>
                    </form>
                </div>
            </div>
        </template>

        {{-- Menu trip --}}
        <template x-if="sheet === 'menu'">
            <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-menu-title" @keydown.escape="close()">
                @include('app.trips._sheet-header', ['titleId' => 'sheet-menu-title', 'title' => 'trip.title'])
                <nav class="space-y-1 px-3 pb-6">
                    <a :href="trip.urls.edit" class="flex items-center gap-3 rounded-2xl px-3 py-3 font-bold hover:bg-brand-50" x-show="trip.can.update">
                        <x-icon name="pencil" class="text-brand-500" /> Ubah detail trip
                    </a>
                    <button type="button" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left font-bold hover:bg-brand-50" @click="openMembers()">
                        <x-icon name="users" class="text-brand-500" /> Teman trip
                        <span class="chip ml-auto" x-text="(trip.members.length + 1) + ' orang'"></span>
                    </button>
                    <a :href="trip.urls.calendar" class="flex items-center gap-3 rounded-2xl px-3 py-3 font-bold hover:bg-brand-50">
                        <x-icon name="calendar" class="text-brand-500" />
                        <span class="flex-1">Simpan ke Kalender
                            <span class="block text-xs font-semibold text-muted">File .ics + alarm — pengingat paling andal di iPhone</span>
                        </span>
                    </a>
                    <a :href="dayRoute(day)" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl px-3 py-3 font-bold hover:bg-brand-50" x-show="day && dayRoute(day)">
                        <x-icon name="route" class="text-brand-500" /> Rute Day <span x-text="day?.position"></span> di Google Maps
                    </a>
                    <form method="POST" action="{{ route('trips.destroy', $trip) }}" x-show="trip.can.delete" class="border-t border-brand-50 pt-1"
                          x-confirm="{ title: 'Hapus trip ini?', message: '&quot;' + trip.title + '&quot; beserta semua jadwal & pengeluarannya akan dihapus permanen.', confirmLabel: 'Hapus trip' }">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left font-bold text-rose-600 hover:bg-rose-50">
                            <x-icon name="trash" /> Hapus trip
                        </button>
                    </form>
                </nav>
            </div>
        </template>
    </div>
@endsection
