<?php

namespace App\Models;

use App\Enums\EmailTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $event_key
 * @property EmailTemplate $template
 * @property int|null $source_id
 * @property int $attempts
 * @property string $status
 * @property string|null $provider_id
 * @property string|null $reset_token
 * @property array<string, mixed>|null $context
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['event_key', 'template', 'user_id', 'source_id', 'context', 'reset_token', 'status', 'attempts',
    'provider_id', 'accepted_at', 'delivered_at', 'failed_at', 'failure'])]
#[Hidden(['reset_token'])]
class EmailDelivery extends Model
{
    protected function casts(): array
    {
        return [
            'template' => EmailTemplate::class,
            'context' => 'array',
            'reset_token' => 'encrypted',
            'attempts' => 'integer',
            'created_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
