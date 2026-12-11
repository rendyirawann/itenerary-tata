<?php

namespace App\Models;

use Database\Factories\TripDayFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu hari di dalam trip (Day 1, Day 2, ...).
 *
 * @property string $id
 * @property string $trip_id
 * @property int $position
 * @property string|null $title
 * @property string|null $notes
 * @property-read Trip $trip
 */
class TripDay extends Model
{
    /** @use HasFactory<TripDayFactory> */
    use HasFactory, HasUlids;

    /** @var list<string> */
    protected $fillable = [
        'position',
        'title',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * Kegiatan diurutkan menurut jam mulai; kegiatan tanpa jam di akhir.
     *
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)
            ->orderByRaw('start_time IS NULL')
            ->orderBy('start_time')
            ->orderBy('position')
            ->orderBy('created_at');
    }

    /** Tanggal hari ini = tanggal mulai trip + (posisi - 1). */
    public function dateFor(?Carbon $tripStart): ?Carbon
    {
        return $tripStart?->copy()->addDays($this->position - 1);
    }
}
