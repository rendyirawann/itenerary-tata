<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\ActivityReminderNotification;
use App\Services\Itinerary\ReminderService;
use App\Services\Itinerary\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Perintah terjadwal pengingat kegiatan.
 */
class ReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_reminders_are_sent_once(): void
    {
        Notification::fake();
        $this->travelTo(now()->setDate(2027, 3, 14)->setTime(4, 0));

        $user = User::factory()->create();
        $trip = app(TripService::class)->create($user, [
            'title' => 'Bajo',
            'start_date' => '2027-03-14',
            'end_date' => '2027-03-14',
            'timezone' => 'Asia/Jakarta',
            'budget' => 0,
        ]);

        $activity = Activity::factory()->create([
            'trip_day_id' => $trip->days()->firstOrFail()->id,
            'start_time' => '04:20',
            'reminder_minutes' => 30,
        ]);
        app(ReminderService::class)->syncTrip($trip->fresh());

        $this->artisan('itinerary:send-reminders')->assertSuccessful();
        Notification::assertSentTo($user, ActivityReminderNotification::class);
        $this->assertNotNull($activity->fresh()->reminded_at);

        // Dijalankan lagi tidak mengirim ulang.
        Notification::fake();
        $this->artisan('itinerary:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_done_activities_are_not_reminded(): void
    {
        Notification::fake();
        $this->travelTo(now()->setDate(2027, 3, 14)->setTime(4, 0));

        $user = User::factory()->create();
        $trip = app(TripService::class)->create($user, [
            'title' => 'Bajo',
            'start_date' => '2027-03-14',
            'end_date' => '2027-03-14',
            'timezone' => 'Asia/Jakarta',
            'budget' => 0,
        ]);

        Activity::factory()->create([
            'trip_day_id' => $trip->days()->firstOrFail()->id,
            'start_time' => '04:20',
            'reminder_minutes' => 30,
            'is_done' => true,
        ]);
        app(ReminderService::class)->syncTrip($trip->fresh());

        $this->artisan('itinerary:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }
}
