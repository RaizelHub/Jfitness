<?php

namespace App\Http\Resources\Mobile;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Member */
class ProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'number' => $this->number,
            'email_verified' => $this->user->hasVerifiedEmail(),
        ];
    }
}
