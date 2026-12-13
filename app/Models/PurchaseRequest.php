<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $member_id
 * @property int $service_offering_id
 * @property string $purpose
 * @property string $status
 * @property int $total_cents
 * @property int $base_price_cents
 * @property array<string, mixed> $snapshot
 * @property-read Member $member
 * @property-read Payment|null $latestPayment
 */
class PurchaseRequest extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'base_price_cents' => 'integer', 'total_cents' => 'integer'];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
