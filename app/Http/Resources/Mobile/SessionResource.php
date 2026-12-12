<?php

namespace App\Http\Resources\Mobile;

use App\Models\ScheduledSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ScheduledSession */
class SessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'starts_at' => $this->starts_at->toISOString(),
            'ends_at' => $this->ends_at->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'service' => $this->service->only(['id', 'name', 'kind']),
            'venue' => $this->venue,
            'equipment' => $this->equipment,
            'fee_cents' => $this->fee_cents,
            'currency' => 'PHP',
            'spots_remaining' => $this->whenHas('occupied', fn (int $occupied) => max(0, $this->capacity - $occupied)),
        ];
    }
}
