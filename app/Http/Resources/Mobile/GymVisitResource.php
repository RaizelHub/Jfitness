<?php

namespace App\Http\Resources\Mobile;

use App\Models\GymVisit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GymVisit */
class GymVisitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'checked_in_at' => $this->checked_in_at->toISOString(),
            'business_date' => $this->business_date,
        ];
    }
}
