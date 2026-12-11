<?php

namespace App\Models;

use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu rencana perjalanan, mis. "Trip ke Labuan Bajo".
 *
 * @property string $id
 * @property string $user_id
 * @property string $title
 * @property string|null $destination
 * @property string|null $cover_emoji
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property string $timezone
 * @property int $budget
 * @property string|null $notes
 */
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory, HasUlids;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'destination',
        'cover_emoji',
        'start_date',
        'end_date',
        'timezone',
        'budget',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /** @return HasMany<TripDay, $this> */
    public function days(): HasMany
    {
        return $this->hasMany(TripDay::class)->orderBy('position');
    }

    /** @return HasMany<Activity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Trip yang dimiliki atau dibagikan ke user.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->where(function (Builder $q) use ($user): void {
            $q->where('user_id', $user->getKey())
                ->orWhereHas('members', fn (Builder $m) => $m->whereKey($user->getKey()));
        });
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->getKey();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->getKey())->exists();
    }

    /** Jumlah hari menurut rentang tanggal, atau null bila tanggal belum lengkap. */
    public function dateSpanInDays(): ?int
    {
        if ($this->start_date === null || $this->end_date === null) {
            return null;
        }

        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }
}
