<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $fingerprint
 * @property string $decision
 * @property string $reason
 * @property int|null $gym_visit_id
 * @property CarbonImmutable $decided_at
 * @property-read GymVisit|null $visit
 */
#[Hidden(['fingerprint'])]
class EntryAttempt extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['decided_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<GymVisit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(GymVisit::class, 'gym_visit_id');
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<User, $this> */
    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
