<?php

namespace App\Http\Resources\Mobile;

use App\Models\SessionBooking;
use App\Services\TrainingPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SessionBooking */
class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $attendance = $this->attendance;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'session' => new SessionResource($this->session),
            'prepaid_balance_id' => $this->member_prepaid_package_id,
            'booked_at' => $this->created_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'can_cancel' => $this->status === 'reserved' && (TrainingPolicy::configured()?->canCancel(now(), $this->session->starts_at) ?? false),
            'attendance' => $attendance === null ? null : [
                'outcome' => $attendance->outcome,
                'recorded_at' => $attendance->recorded_at->toISOString(),
                'credit_deducted' => $attendance->deduction !== null,
            ],
        ];
    }
}
