<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Trip;
use App\Models\User;
use App\Services\Itinerary\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur utama trip: buat trip + hari otomatis, kegiatan, centang, pengeluaran,
 * budget, anggota, ekspor kalender, dan pencegahan IDOR.
 */
class TripTest extends TestCase
{
    use RefreshDatabase;

    private function makeTrip(User $owner, array $data = []): Trip
    {
        return app(TripService::class)->create($owner, array_merge([
            'title' => 'Labuan Bajo',
            'destination' => 'Labuan Bajo, NTT',
            'cover_emoji' => '🐉',
            'start_date' => '2027-03-14',
            'end_date' => '2027-03-16',
            'timezone' => 'Asia/Makassar',
            'budget' => 5_000_000,
            'notes' => null,
        ], $data));
    }

    public function test_creating_a_trip_generates_one_day_per_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/trips', [
            'title' => 'Trip ke Bajo',
            'start_date' => '2027-03-14',
            'end_date' => '2027-03-16',
            'timezone' => 'Asia/Makassar',
            'budget' => '7500000',
        ]);

        $trip = Trip::query()->firstOrFail();
        $response->assertRedirect(route('trips.show', $trip));
        $this->assertSame(3, $trip->days()->count());
        $this->assertSame(7_500_000, $trip->budget);
    }

    public function test_trip_form_validation_is_in_indonesian(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/trips/create')
            ->post('/trips', ['title' => '', 'timezone' => 'Asia/Jakarta'])
            ->assertRedirect('/trips/create')
            ->assertSessionHasErrors(['title' => 'Nama trip wajib diisi.']);
    }

    public function test_owner_can_view_trip_pages(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $this->actingAs($user)->get('/trips')->assertOk()->assertSee('Labuan Bajo');
        $this->actingAs($user)->get(route('trips.show', $trip))->assertOk()->assertSee('trip-config', false);
        $this->actingAs($user)->get(route('trips.edit', $trip))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($user)->getJson(route('trips.data', $trip))->assertOk()->assertJsonCount(3, 'trip.days');
    }

    public function test_other_users_cannot_access_a_trip(): void
    {
        $trip = $this->makeTrip(User::factory()->create());
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('trips.show', $trip))->assertForbidden();
        $this->actingAs($stranger)->getJson(route('trips.data', $trip))->assertForbidden();
        $this->actingAs($stranger)->putJson(route('trips.update', $trip), ['title' => 'x', 'timezone' => 'Asia/Jakarta'])->assertForbidden();
        $this->actingAs($stranger)->delete(route('trips.destroy', $trip))->assertForbidden();
        $this->actingAs($stranger)->get(route('trips.calendar', $trip))->assertForbidden();
    }

    public function test_activity_lifecycle_updates_summary(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        $day = $trip->days()->firstOrFail();

        $created = $this->actingAs($user)->postJson(route('trips.activities.store', $trip), [
            'trip_day_id' => $day->id,
            'title' => 'Sunrise Pulau Padar',
            'category' => 'sightseeing',
            'start_time' => '05:00',
            'end_time' => '07:30',
            'to_name' => 'Pulau Padar',
            'to_lat' => -8.65,
            'to_lng' => 119.58,
            'estimated_cost' => 250_000,
            'reminder_minutes' => 30,
        ])->assertCreated()->assertJsonPath('trip.summary.estimated', 250_000);

        $activity = Activity::query()->findOrFail($created->json('activity_id'));

        // Pengingat dihitung di zona waktu trip (WITA) lalu disimpan di zona aplikasi.
        $this->assertSame('2027-03-14 03:30', $activity->remind_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));

        $this->actingAs($user)
            ->patchJson(route('trips.activities.toggle', [$trip, $activity]), ['is_done' => true])
            ->assertOk()
            ->assertJsonPath('trip.summary.activities_done', 1);

        $this->actingAs($user)->postJson(route('trips.expenses.store', $trip), [
            'title' => 'Tiket masuk',
            'amount' => 150_000,
            'category' => 'ticket',
            'activity_id' => $activity->id,
        ])->assertCreated()
            ->assertJsonPath('trip.summary.spent', 150_000)
            ->assertJsonPath('trip.summary.remaining', 4_850_000);

        $this->actingAs($user)
            ->putJson(route('trips.update', $trip), [
                'title' => $trip->title,
                'timezone' => $trip->timezone,
                'start_date' => '2027-03-14',
                'end_date' => '2027-03-16',
                'budget' => 6_000_000,
            ])
            ->assertOk()
            ->assertJsonPath('trip.summary.remaining', 5_850_000);

        $this->actingAs($user)->deleteJson(route('trips.activities.destroy', [$trip, $activity]))->assertOk();
        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_activity_validation_errors_are_returned_as_json(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $this->actingAs($user)->postJson(route('trips.activities.store', $trip), [
            'trip_day_id' => $trip->days()->firstOrFail()->id,
            'title' => '',
            'category' => 'tidak-ada',
            'start_time' => '25:99',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['title', 'category', 'start_time']);
    }

    public function test_records_from_another_trip_cannot_be_touched(): void
    {
        $owner = User::factory()->create();
        $mine = $this->makeTrip($owner);
        $theirs = $this->makeTrip(User::factory()->create());

        $foreignActivity = Activity::factory()->create(['trip_day_id' => $theirs->days()->firstOrFail()->id]);

        // Activity milik trip lain lewat URL trip sendiri → 404 (scoped binding).
        $this->actingAs($owner)
            ->patchJson(route('trips.activities.toggle', [$mine, $foreignActivity]), ['is_done' => true])
            ->assertNotFound();

        // Hari milik trip lain tidak bisa dipakai sebagai tujuan kegiatan.
        $this->actingAs($owner)->postJson(route('trips.activities.store', $mine), [
            'trip_day_id' => $theirs->days()->firstOrFail()->id,
            'title' => 'Nyusup',
            'category' => 'other',
        ])->assertUnprocessable()->assertJsonValidationErrors('trip_day_id');
    }

    public function test_members_can_edit_but_only_owner_manages_members(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create(['username' => 'sahabat']);
        $trip = $this->makeTrip($owner);

        $this->actingAs($owner)
            ->postJson(route('trips.members.store', $trip), ['identifier' => 'sahabat'])
            ->assertSuccessful();

        $this->actingAs($friend)->get(route('trips.show', $trip))->assertOk();
        $this->actingAs($friend)->postJson(route('trips.days.store', $trip))->assertCreated();
        $this->actingAs($friend)->postJson(route('trips.members.store', $trip), ['identifier' => 'siapa'])->assertForbidden();
        $this->actingAs($friend)->delete(route('trips.destroy', $trip))->assertForbidden();
    }

    public function test_calendar_export_contains_alarms(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        Activity::factory()->create([
            'trip_day_id' => $trip->days()->firstOrFail()->id,
            'title' => 'Snorkeling',
            'reminder_minutes' => 15,
        ]);

        $response = $this->actingAs($user)->get(route('trips.calendar', $trip))->assertOk();

        $this->assertStringContainsString('text/calendar', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('BEGIN:VEVENT', $response->getContent());
        $this->assertStringContainsString('BEGIN:VALARM', $response->getContent());
        $this->assertStringContainsString('Snorkeling', $response->getContent());
    }

    public function test_activity_can_move_to_another_day_and_days_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        [$day1, $day2, $day3] = $trip->days()->get()->all();

        $activity = Activity::factory()->create(['trip_day_id' => $day1->id, 'title' => 'Makan malam']);

        $this->actingAs($user)->patchJson(route('trips.activities.update', [$trip, $activity]), [
            'trip_day_id' => $day2->id,
            'title' => 'Makan malam seafood',
            'category' => 'food',
            'start_time' => '19:00',
        ])->assertOk();

        $activity->refresh();
        $this->assertSame($day2->id, $activity->trip_day_id);
        $this->assertSame('Makan malam seafood', $activity->title);

        $this->actingAs($user)->patchJson(route('trips.days.update', [$trip, $day3]), ['title' => 'Pulang'])->assertOk();
        $this->actingAs($user)->deleteJson(route('trips.days.destroy', [$trip, $day1]))->assertOk();

        $this->assertSame([1, 2], $trip->days()->pluck('position')->all());
        $this->assertSame(1, $day2->fresh()->position);
    }

    public function test_menambah_hari_memajukan_tanggal_pulang(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $this->actingAs($user)->postJson(route('trips.days.store', $trip))->assertCreated();

        $this->assertSame(4, $trip->days()->count());
        $this->assertSame('2027-03-17', $trip->fresh()->end_date->toDateString());
    }

    public function test_hari_yang_dihapus_tidak_muncul_lagi_setelah_trip_diubah(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        $lastDay = $trip->days()->where('position', 3)->firstOrFail();

        $this->actingAs($user)->deleteJson(route('trips.days.destroy', [$trip, $lastDay]))->assertOk();
        $trip->refresh();
        $this->assertSame('2027-03-15', $trip->end_date->toDateString());

        // Form ubah trip dikirim ulang dengan tanggal terbaru dari database.
        $this->actingAs($user)->putJson(route('trips.update', $trip), [
            'title' => 'Labuan Bajo santai',
            'start_date' => $trip->start_date->toDateString(),
            'end_date' => $trip->end_date->toDateString(),
            'timezone' => $trip->timezone,
        ])->assertOk();

        $this->assertSame(2, $trip->days()->count());
    }

    public function test_owner_can_delete_trip(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $this->actingAs($user)->delete(route('trips.destroy', $trip))->assertRedirect(route('trips.index'));
        $this->assertDatabaseMissing('trips', ['id' => $trip->id]);
        $this->assertDatabaseCount('trip_days', 0);
    }
}
