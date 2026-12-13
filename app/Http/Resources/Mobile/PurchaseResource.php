<?php

namespace App\Http\Resources\Mobile;

use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PurchaseRequest */
class PurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'offering_id' => $this->service_offering_id,
            'offering_name' => $this->snapshot['offering']['name'] ?? null,
            'offering_type' => $this->snapshot['offering']['type'] ?? null,
            'price_label' => $this->snapshot['price_label'] ?? null,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'latest_payment_status' => $this->whenLoaded('latestPayment', fn () => $this->latestPayment?->status),
            'total_cents' => $this->total_cents,
            'currency' => 'PHP',
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
