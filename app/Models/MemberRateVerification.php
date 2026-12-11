<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $member_id
 * @property int $rate_category_id
 * @property string $status
 * @property bool $identification_checked
 * @property-read Member $member
 * @property-read RateCategory $category
 */
class MemberRateVerification extends Model
{
    protected function casts(): array
    {
        return ['reviewed_at' => 'immutable_datetime', 'identification_checked' => 'boolean'];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<RateCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RateCategory::class, 'rate_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
