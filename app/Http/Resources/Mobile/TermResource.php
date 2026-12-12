<?php

namespace App\Http\Resources\Mobile;

use App\Models\MembershipTerm;
use App\Services\GymEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TermResource extends JsonResource
{
    /** @var MembershipTerm */
    public $resource;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource->id, ...GymEntry::termDetails($this->resource, now())];
    }
}
