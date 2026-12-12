<?php

namespace App\Http\Resources\Mobile;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purchase_id' => $this->purchase_request_id,
            'offering_name' => $this->purchase->snapshot['offering']['name'] ?? null,
            'amount_cents' => $this->amount_cents,
            'currency' => 'PHP',
            'status' => $this->status,
            'method' => $this->method_snapshot['name'] ?? null,
            'reference' => $this->reference,
            'has_evidence' => $this->evidence_path !== null,
            'rejection_reason' => $this->rejection_reason,
            'receipt_id' => $this->receipt?->id,
            'submitted_at' => $this->created_at?->toISOString(),
            'reviewed_at' => $this->verified_at?->toISOString(),
        ];
    }
}
