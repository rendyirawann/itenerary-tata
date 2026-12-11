<?php

namespace App\Http\Controllers\Itinerary;

use App\Enums\ActivityCategory;
use App\Enums\ExpenseCategory;
use App\Enums\ReminderOffset;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Itinerary\Concerns\RespondsWithTrip;
use App\Http\Requests\Itinerary\StoreTripRequest;
use App\Http\Requests\Itinerary\UpdateTripRequest;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use App\Models\User;
use App\Services\Itinerary\CalendarExportService;
use App\Services\Itinerary\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Halaman daftar trip, form trip, dan halaman detail trip.
 */
class TripController extends Controller
{
    use RespondsWithTrip;

    public function __construct(private readonly TripService $trips) {}

    /** Beranda aplikasi: trip yang akan datang, sedang berjalan, dan selesai. */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $trips = Trip::query()
            ->accessibleBy($user)
            ->withCount([
                'activities',
                'activities as done_activities_count' => fn ($q) => $q->where('is_done', true),
            ])
            ->withSum('expenses', 'amount')
            ->orderByRaw('start_date IS NULL')
            ->orderByDesc('start_date')
            ->orderByDesc('created_at')
            ->get();

        $today = now()->startOfDay();

        [$upcoming, $past] = $trips->partition(
            fn (Trip $trip): bool => $trip->end_date === null || $trip->end_date->greaterThanOrEqualTo($today)
        );

        return view('app.trips.index', [
            'upcoming' => $upcoming->sortBy(fn (Trip $t) => $t->start_date?->timestamp ?? PHP_INT_MAX)->values(),
            'past' => $past->values(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Trip::class);

        return view('app.trips.form', [
            'trip' => new Trip(['timezone' => config('app.timezone'), 'cover_emoji' => '🏝️']),
            'timezones' => config('itinerary.timezones'),
        ]);
    }

    public function store(StoreTripRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $trip = $this->trips->create($user, $request->tripData());

        return redirect()
            ->route('trips.show', $trip)
            ->with('success', 'Trip berhasil dibuat. Yuk isi jadwalnya! 💗');
    }

    public function show(Request $request, Trip $trip): View
    {
        $this->authorize('view', $trip);

        return view('app.trips.show', [
            'trip' => $trip,
            'payload' => (new TripResource($this->loadTrip($trip)))->resolve($request),
            'options' => [
                'activityCategories' => ActivityCategory::options(),
                'expenseCategories' => ExpenseCategory::options(),
                'reminders' => ReminderOffset::options(),
            ],
            'initialDay' => $request->string('day')->toString() ?: null,
        ]);
    }

    /** Payload JSON terbaru (dipakai untuk refresh dan pengingat di latar). */
    public function data(Request $request, Trip $trip): JsonResponse
    {
        $this->authorize('view', $trip);

        return response()->json([
            'status' => 'success',
            'trip' => (new TripResource($this->loadTrip($trip)))->resolve($request),
        ]);
    }

    public function edit(Trip $trip): View
    {
        $this->authorize('update', $trip);

        return view('app.trips.form', [
            'trip' => $trip,
            'timezones' => config('itinerary.timezones'),
        ]);
    }

    public function update(UpdateTripRequest $request, Trip $trip): RedirectResponse|JsonResponse
    {
        $this->trips->update($trip, $request->tripData());

        // Ubah budget dari halaman trip (AJAX) cukup mengembalikan payload terbaru.
        if ($request->expectsJson()) {
            return $this->tripResponse($trip, 'Budget trip disimpan.');
        }

        return redirect()
            ->route('trips.show', $trip)
            ->with('success', 'Perubahan trip disimpan.');
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $this->authorize('delete', $trip);

        $title = $trip->title;
        $this->trips->delete($trip);

        return redirect()
            ->route('trips.index')
            ->with('success', "Trip \"{$title}\" dihapus.");
    }

    /** Unduh jadwal sebagai file kalender (.ics) lengkap dengan alarm. */
    public function calendar(Trip $trip, CalendarExportService $calendar): Response
    {
        $this->authorize('view', $trip);

        $filename = Str::slug($trip->title) ?: 'trip';

        return response($calendar->build($trip), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.ics"',
        ]);
    }
}
