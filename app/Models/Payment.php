<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $purchase_request_id
 * @property int $payment_method_id
 * @property int $amount_cents
 * @property string $status
 * @property string|null $reference
 * @property string|null $rejection_reason
 * @property string|null $evidence_path
 * @property string|null $evidence_mime
 * @property CarbonImmutable|null $verified_at
 * @property array<string, mixed> $method_snapshot
 * @property-read PurchaseRequest $purchase
 * @property-read Receipt|null $receipt
 */
#[Hidden(['evidence_path', 'evidence_mime', 'reference_key'])]
class Payment extends Model
{
    public const STATES = ['pending', 'confirmed', 'rejected'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'method_snapshot' => 'array', 'verified_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<PurchaseRequest, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return HasOne<Receipt, $this> */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
