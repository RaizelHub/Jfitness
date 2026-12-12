<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property CarbonImmutable $checked_in_at
 * @property string $method
 * @property string $business_date
 */
class GymVisit extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['checked_in_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<MembershipTerm, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(MembershipTerm::class, 'membership_term_id');
    }

    /** @return BelongsTo<User, $this> */
    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
