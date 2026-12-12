<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $outcome
 * @property CarbonImmutable $recorded_at
 * @property-read SessionDeduction|null $deduction
 */
#[Fillable(['session_booking_id', 'recorded_by', 'outcome', 'recorded_at', 'policy_reference'])]
class AttendanceOutcome extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'recorded_at' => 'immutable_datetime',
        ];
    }

    /** @return HasOne<SessionDeduction, $this> */
    public function deduction(): HasOne
    {
        return $this->hasOne(SessionDeduction::class);
    }
}
