<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $member_id
 * @property int $credits_remaining
 * @property int $credits_granted
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $expires_at
 * @property array<string, mixed> $snapshot
 * @property-read Member $member
 * @property-read Collection<int, SessionBooking> $bookings
 * @property-read Collection<int, SessionDeduction> $deductions
 */
#[Fillable(['member_id', 'prepaid_package_id', 'purchase_request_id', 'credits_granted', 'credits_remaining', 'starts_at', 'expires_at', 'snapshot'])]
class MemberPrepaidPackage extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<SessionBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(SessionBooking::class);
    }

    /** @return HasMany<SessionDeduction, $this> */
    public function deductions(): HasMany
    {
        return $this->hasMany(SessionDeduction::class);
    }
}
