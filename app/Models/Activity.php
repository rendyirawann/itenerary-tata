<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\ReminderOffset;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu kegiatan di jadwal harian (breakdown kegiatan).
 *
 * @property string $id
 * @property string $trip_id
 * @property string $trip_day_id
 * @property string $title
 * @property ActivityCategory $category
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $from_name
 * @property string|null $from_address
 * @property string|null $from_lat
 * @property string|null $from_lng
 * @property string|null $from_place_id
 * @property string|null $to_name
 * @property string|null $to_address
 * @property string|null $to_lat
 * @property string|null $to_lng
 * @property string|null $to_place_id
 * @property int $estimated_cost
 * @property string|null $notes
 * @property bool $is_done
 * @property Carbon|null $done_at
 * @property ReminderOffset|null $reminder_minutes
 * @property Carbon|null $remind_at
 * @property Carbon|null $reminded_at
 * @property int $position
 * @property-read Trip $trip
 * @property-read TripDay $day
 */
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory, HasUlids;

    /** Kolom lokasi yang diisi dari input "Dari" / "Ke". */
    public const LOCATION_FIELDS = ['name', 'address', 'lat', 'lng', 'place_id'];

    /** @var list<string> */
    protected $fillable = [
        'title',
        'category',
        'start_time',
        'end_time',
        'from_name',
        'from_address',
        'from_lat',
        'from_lng',
        'from_place_id',
        'to_name',
        'to_address',
        'to_lat',
        'to_lng',
        'to_place_id',
        'estimated_cost',
        'notes',
        'reminder_minutes',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ActivityCategory::class,
            'reminder_minutes' => ReminderOffset::class,
            'estimated_cost' => 'integer',
            'is_done' => 'boolean',
            'done_at' => 'datetime',
            'remind_at' => 'datetime',
            'reminded_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return BelongsTo<TripDay, $this> */
    public function day(): BelongsTo
    {
        return $this->belongsTo(TripDay::class, 'trip_day_id');
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->orderBy('created_at');
    }

    /**
     * Pengingat yang sudah jatuh tempo dan belum dikirim.
     *
     * @param  Builder<Activity>  $query
     */
    public function scopeDueForReminder(Builder $query, Carbon $now, int $graceMinutes): void
    {
        $query->whereNotNull('remind_at')
            ->whereNull('reminded_at')
            ->where('is_done', false)
            ->where('remind_at', '<=', $now)
            ->where('remind_at', '>=', $now->copy()->subMinutes($graceMinutes));
    }

    /** Jam dalam format HH:MM, tanpa detik. */
    public static function formatTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
