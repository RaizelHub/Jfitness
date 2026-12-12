<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $purchase_request_id
 * @property int|null $membership_term_id
 * @property CarbonImmutable $confirmed_at
 * @property string $number
 * @property int $amount_cents
 * @property array<string, mixed> $snapshot
 * @property-read Payment $payment
 */
class Receipt extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'amount_cents' => 'integer', 'confirmed_at' => 'immutable_datetime'];
    }

    /** @return array<string, mixed> */
    public function displayData(): array
    {
        return [
            ...$this->only(['id', 'number', 'amount_cents', 'business_date', 'confirmed_at']),
            'snapshot' => collect($this->snapshot)->only(['member', 'offering', 'payment_method', 'verifier', 'period', 'purpose'])->all(),
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
