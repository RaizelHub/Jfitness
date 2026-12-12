<?php

namespace App\Http\Resources\Mobile;

use App\Models\MemberPrepaidPackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MemberPrepaidPackage */
class PrepaidBalanceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $held = (int) $this->getAttribute('held');

        return [
            'id' => $this->id,
            'package_name' => $this->snapshot['name'] ?? null,
            'starts_at' => $this->starts_at->toISOString(),
            'expires_at' => $this->expires_at->toISOString(),
            'credits_granted' => $this->credits_granted,
            'credits_remaining' => $this->credits_remaining,
            'credits_held' => $held,
            'credits_unreserved' => max(0, $this->credits_remaining - $held),
        ];
    }
}
