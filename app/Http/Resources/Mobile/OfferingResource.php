<?php

namespace App\Http\Resources\Mobile;

use App\Models\ServiceOffering;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferingResource extends JsonResource
{
    /** @var ServiceOffering */
    public $resource;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'type', 'name', 'description', 'base_price_cents', 'duration', 'duration_unit', 'benefits', 'entry_privileges']);
    }
}
