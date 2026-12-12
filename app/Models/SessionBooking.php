<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $member_id
 * @property int $scheduled_session_id
 * @property int $member_prepaid_package_id
 * @property string $status
 * @property CarbonImmutable|null $cancelled_at
 * @property-read Member $member
 * @property-read ScheduledSession $session
 * @property-read MemberPrepaidPackage $package
 * @property-read AttendanceOutcome|null $attendance
 */
#[Fillable(['member_id', 'scheduled_session_id', 'member_prepaid_package_id', 'status', 'policy_reference', 'cancelled_by', 'cancelled_at', 'cancellation_policy_reference'])]
class SessionBooking extends Model
{
    protected function casts(): array
    {
        return [
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<ScheduledSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ScheduledSession::class, 'scheduled_session_id');
    }

    /** @return BelongsTo<MemberPrepaidPackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(MemberPrepaidPackage::class, 'member_prepaid_package_id');
    }

    /** @return HasOne<AttendanceOutcome, $this> */
    public function attendance(): HasOne
    {
        return $this->hasOne(AttendanceOutcome::class);
    }
}
