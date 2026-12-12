<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $member_id
 * @property int $service_offering_id
 * @property string $service_type
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $expires_at
 * @property array<string, mixed> $snapshot
 */
class MembershipTerm extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'starts_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime'];
    }

    /** @param Builder<self> $query */
    public function scopeActiveAt(Builder $query, \DateTimeInterface $at): void
    {
        $query->where('starts_at', '<=', $at)->where('expires_at', '>', $at);
    }

    /** @param Builder<self> $query */
    public function scopeConfirmedAccess(Builder $query): void
    {
        $query->whereHas('purchase', fn ($purchase) => $purchase->where('status', 'paid'))
            ->whereHas('receipt', fn ($receipt) => $receipt
                ->whereColumn('receipts.purchase_request_id', 'membership_terms.purchase_request_id')
                ->whereHas('payment', fn ($payment) => $payment->where('status', 'confirmed')
                    ->whereColumn('payments.purchase_request_id', 'receipts.purchase_request_id')));
    }

    /** @return BelongsTo<PurchaseRequest, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    /** @return HasOne<Receipt, $this> */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
