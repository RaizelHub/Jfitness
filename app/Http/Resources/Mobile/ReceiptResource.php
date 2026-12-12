<?php

namespace App\Http\Resources\Mobile;

use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Receipt */
class ReceiptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'payment_id' => $this->payment_id,
            'amount_cents' => $this->amount_cents,
            'currency' => 'PHP',
            'confirmed_at' => $this->confirmed_at->toISOString(),
            'business_date' => $this->business_date,
            'member' => [
                'name' => $this->snapshot['member']['name'] ?? null,
                'number' => $this->snapshot['member']['number'] ?? null,
            ],
            'offering' => [
                'name' => $this->snapshot['offering']['name'] ?? null,
                'type' => $this->snapshot['offering']['type'] ?? null,
            ],
            'payment_method' => $this->snapshot['payment_method']['name'] ?? null,
            'purpose' => $this->snapshot['purpose'] ?? null,
            'period' => [
                'starts_at' => $this->snapshot['period']['starts_at'] ?? null,
                'expires_at' => $this->snapshot['period']['expires_at'] ?? null,
            ],
        ];
    }
}
