<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $member_id
 * @property string|null $payload
 * @property CarbonImmutable|null $revoked_at
 */
#[Hidden(['payload', 'digest'])]
class MemberQrIdentifier extends Model
{
    public const PREFIX = 'jfitness:member:v1:';

    protected function casts(): array
    {
        return ['payload' => 'encrypted', 'revoked_at' => 'immutable_datetime'];
    }
}
