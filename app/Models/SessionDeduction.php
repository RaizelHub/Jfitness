<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read AttendanceOutcome $attendance
 */
#[Fillable(['attendance_outcome_id', 'member_prepaid_package_id', 'balance_before', 'balance_after', 'deducted_at'])]
class SessionDeduction extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'deducted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<AttendanceOutcome, $this> */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(AttendanceOutcome::class, 'attendance_outcome_id');
    }
}
