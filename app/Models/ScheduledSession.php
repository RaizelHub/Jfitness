<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $coach_profile_id
 * @property int $training_service_id
 * @property int $capacity
 * @property int $fee_cents
 * @property string $title
 * @property bool $open
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable|null $cancelled_at
 * @property-read CoachProfile $coach
 * @property-read TrainingService $service
 * @property-read Collection<int, SessionBooking> $bookings
 */
#[Fillable(['coach_profile_id', 'training_service_id', 'title', 'starts_at', 'ends_at', 'capacity', 'fee_cents', 'venue', 'equipment', 'open', 'cancelled_at'])]
class ScheduledSession extends Model
{
    protected function casts(): array
    {
        return [
            'open' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'fee_cents' => 'integer',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeAvailableToMembers(Builder $query, DateTimeInterface $at): void
    {
        $query->whereNull('cancelled_at')->where('open', true)->where('starts_at', '>', $at)
            ->whereHas('coach', fn ($coach) => $coach->where('active', true))
            ->whereHas('service', fn ($service) => $service->where('active', true))
            ->withCount(['bookings as occupied' => fn ($bookings) => $bookings->where('status', '!=', 'cancelled')]);
    }

    /** @return BelongsTo<CoachProfile, $this> */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class, 'coach_profile_id');
    }

    /** @return BelongsTo<TrainingService, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(TrainingService::class, 'training_service_id');
    }

    /** @return HasMany<SessionBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(SessionBooking::class);
    }
}
