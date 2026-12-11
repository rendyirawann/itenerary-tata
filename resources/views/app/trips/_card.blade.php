{{-- Kartu trip di daftar. --}}
@php
    $today = now()->startOfDay();
    $total = (int) $trip->activities_count;
    $done = (int) $trip->done_activities_count;
    $progress = $total > 0 ? (int) round($done / $total * 100) : 0;
    $spent = (int) ($trip->expenses_sum_amount ?? 0);
    $budget = (int) $trip->budget;
    $days = $trip->dateSpanInDays();

    if ($trip->start_date && $trip->start_date->greaterThan($today)) {
        $diff = (int) $today->diffInDays($trip->start_date);
        $status = $diff === 1 ? 'Besok! 🎉' : "H-{$diff}";
        $statusClass = 'bg-brand-600 text-white';
    } elseif ($trip->end_date && $trip->end_date->lessThan($today)) {
        $status = 'Selesai';
        $statusClass = 'bg-brand-50 text-brand-500';
    } elseif ($trip->start_date) {
        $status = 'Sedang berjalan ✈️';
        $statusClass = 'bg-emerald-500 text-white';
    } else {
        $status = 'Wishlist ✨';
        $statusClass = 'bg-brand-50 text-brand-600';
    }

    $range = match (true) {
        ! $trip->start_date => null,
        $trip->start_date->isSameDay($trip->end_date ?? $trip->start_date) => $trip->start_date->translatedFormat('j M Y'),
        $trip->start_date->isSameMonth($trip->end_date) => $trip->start_date->translatedFormat('j') . '–' . $trip->end_date->translatedFormat('j M Y'),
        default => $trip->start_date->translatedFormat('j M') . ' – ' . $trip->end_date?->translatedFormat('j M Y'),
    };
@endphp

<a href="{{ route('trips.show', $trip) }}" class="card group block p-5 transition hover:-translate-y-0.5 hover:shadow-pop active:scale-[0.99] {{ $muted ?? false ? 'opacity-80' : '' }}">
    <div class="flex items-start gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-3xl ring-1 ring-brand-100">{{ $trip->cover_emoji ?: '🧳' }}</span>
        <div class="min-w-0 flex-1">
            <h3 class="truncate text-lg leading-tight font-extrabold text-brand-950">{{ $trip->title }}</h3>
            @if ($trip->destination)
                <p class="mt-0.5 flex items-center gap-1 truncate text-sm text-muted"><x-icon name="map-pin" class="size-3.5" /> {{ $trip->destination }}</p>
            @endif
            <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold text-brand-700">
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $statusClass }}">{{ $status }}</span>
                @if ($range)
                    <span class="flex items-center gap-1"><x-icon name="calendar" class="size-3.5" /> {{ $range }}</span>
                @endif
                @if ($days)
                    <span>· {{ $days }} hari</span>
                @endif
                @if ($trip->user_id !== auth()->id())
                    <span class="chip">👭 Dibagikan</span>
                @endif
            </p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
        <div>
            <div class="flex justify-between font-bold"><span class="text-muted">Checklist</span><span>{{ $done }}/{{ $total }}</span></div>
            <div class="progress mt-1.5"><span style="width: {{ $progress }}%"></span></div>
        </div>
        <div>
            <div class="flex justify-between font-bold">
                <span class="text-muted">Terpakai</span>
                <span class="{{ $budget > 0 && $spent > $budget ? 'text-rose-600' : '' }}">{{ \App\Support\Money::short($spent) }}</span>
            </div>
            <div class="progress mt-1.5">
                <span style="width: {{ $budget > 0 ? min(100, (int) round($spent / $budget * 100)) : 0 }}%"
                      class="{{ $budget > 0 && $spent > $budget ? '!from-rose-400 !to-rose-600' : '' }}"></span>
            </div>
            <p class="mt-1 text-right text-xs text-muted">dari {{ $budget > 0 ? \App\Support\Money::short($budget) : 'budget belum diatur' }}</p>
        </div>
    </div>
</a>
