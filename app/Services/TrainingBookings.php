<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Events\TrainingEvent;
use App\Models\AttendanceOutcome;
use App\Models\Member;
use App\Models\MemberPrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\SessionBooking;
use App\Models\SessionDeduction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TrainingBookings
{
    public function reserve(User $actor, Member $member, ScheduledSession $session): SessionBooking
    {
        Gate::forUser($actor)->authorize('requestOffering', $member);

        return DB::transaction(function () use ($member, $session): SessionBooking {
            $account = Member::query()->lockForUpdate()->findOrFail($member->id);
            $slot = ScheduledSession::query()->lockForUpdate()->findOrFail($session->id);
            $existing = $slot->bookings()->where('member_id', $account->id)->where('status', '!=', 'cancelled')->first();

            if ($existing !== null && $existing->status === 'reserved') {
                return $existing;
            }

            $policy = $this->policy('booking');
            abort_if($account->archived_at !== null, 403);

            if ($existing !== null || ! $slot->open || $slot->cancelled_at !== null || $slot->starts_at->lte(now())
                || ! $slot->coach->active || ! $slot->service->active
                || ! $slot->coach->services()->whereKey($slot->training_service_id)->exists()
                || ! TrainingSchedule::covers($slot->coach->availability, $slot->starts_at, $slot->ends_at)
                || $slot->bookings()->where('status', '!=', 'cancelled')->count() >= $slot->capacity) {
                throw ValidationException::withMessages(['booking' => 'This session no longer has an available slot.']);
            }

            if (SessionBooking::query()->where('member_id', $account->id)->where('status', 'reserved')
                ->whereHas('session', fn ($sessions) => $sessions->where('starts_at', '<', $slot->ends_at)->where('ends_at', '>', $slot->starts_at))->exists()) {
                throw ValidationException::withMessages(['booking' => 'You already have a reservation at this time.']);
            }

            $package = $this->eligiblePackage($account, $slot);
            if ($package === null) {
                throw ValidationException::withMessages(['booking' => 'No confirmed package has an available credit for this service and session date.']);
            }

            $booking = SessionBooking::create([
                'member_id' => $account->id,
                'scheduled_session_id' => $slot->id,
                'member_prepaid_package_id' => $package->id,
                'policy_reference' => $policy->reference,
                'status' => 'reserved',
            ]);
            event(TrainingEvent::bookingConfirmed($account->id, $booking->id));

            return $booking;
        }, attempts: 3);
    }

    public function cancel(User $actor, SessionBooking $booking): void
    {
        Gate::forUser($actor)->authorize('view', $booking);

        DB::transaction(function () use ($actor, $booking): void {
            [, $session, $record] = $this->lockBooking($booking);
            if ($record->status === 'cancelled') {
                return;
            }

            $policy = $this->policy('booking');
            if ($record->status !== 'reserved' || ! $policy->canCancel(now(), $session->starts_at)) {
                throw ValidationException::withMessages(['booking' => 'Cancellation is unavailable for this booking under the approved policy.']);
            }

            $record->update([
                'status' => 'cancelled',
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_policy_reference' => $policy->reference,
            ]);
            event(TrainingEvent::bookingCancelled($record->member_id, $record->id));
        }, attempts: 3);
    }

    public function recordAttendance(User $actor, SessionBooking $booking, string $outcome): AttendanceOutcome
    {
        abort_unless($actor->role === UserRole::Admin, 403);

        return DB::transaction(function () use ($actor, $booking, $outcome): AttendanceOutcome {
            [$member, $session, $record] = $this->lockBooking($booking);
            $existing = $record->attendance()->first();
            if ($existing?->outcome === $outcome) {
                return $existing;
            }

            $policy = $this->policy('outcome');
            $now = now();
            if ($record->status !== 'reserved' || $session->cancelled_at !== null || $now->lt($session->starts_at)
                || ! in_array($outcome, ['attended', 'missed'], true)
                || ($outcome === 'missed' && (! $policy->recordMissed || $now->lt($session->ends_at)))) {
                throw ValidationException::withMessages(['outcome' => 'This attendance outcome is unavailable for the booking.']);
            }

            $package = MemberPrepaidPackage::query()->where('member_id', $member->id)
                ->lockForUpdate()->findOrFail($record->member_prepaid_package_id);
            if ($outcome === 'attended' && ($member->archived_at !== null || $package->credits_remaining < 1 || ! $this->covers($package, $session))) {
                throw ValidationException::withMessages(['outcome' => 'This booking no longer has an eligible prepaid credit.']);
            }

            $attendance = AttendanceOutcome::create([
                'session_booking_id' => $record->id,
                'outcome' => $outcome,
                'recorded_by' => $actor->id,
                'recorded_at' => $now,
                'policy_reference' => $policy->reference,
            ]);
            if ($outcome === 'attended') {
                $before = $package->credits_remaining;
                $package->update(['credits_remaining' => $before - 1]);
                SessionDeduction::create([
                    'attendance_outcome_id' => $attendance->id,
                    'member_prepaid_package_id' => $package->id,
                    'balance_before' => $before,
                    'balance_after' => $before - 1,
                    'deducted_at' => $now,
                ]);
                event(TrainingEvent::attendanceConfirmed($record->member_id, $record->id));
            }

            $record->update(['status' => $outcome]);

            return $attendance;
        }, attempts: 3);
    }

    private function eligiblePackage(Member $member, ScheduledSession $session): ?MemberPrepaidPackage
    {
        $candidates = MemberPrepaidPackage::query()->where('member_id', $member->id)->where('credits_remaining', '>', 0)
            ->where('starts_at', '<=', $session->starts_at)->where('expires_at', '>', $session->starts_at)
            ->withCount(['bookings as held_credits' => fn ($query) => $query->where('status', 'reserved')])
            ->oldest('expires_at')->oldest('id')->lockForUpdate()->get();

        return $candidates->first(fn (MemberPrepaidPackage $package) => $package->credits_remaining > (int) $package->getAttribute('held_credits')
            && $this->covers($package, $session));
    }

    private function covers(MemberPrepaidPackage $package, ScheduledSession $session): bool
    {
        return $package->starts_at->lte($session->starts_at) && $package->expires_at->gt($session->starts_at)
            && in_array($session->training_service_id, array_column($package->snapshot['services'] ?? [], 'id'), true);
    }

    /** @return array{Member, ScheduledSession, SessionBooking} */
    private function lockBooking(SessionBooking $booking): array
    {
        return [
            Member::query()->lockForUpdate()->findOrFail($booking->member_id),
            ScheduledSession::query()->lockForUpdate()->findOrFail($booking->scheduled_session_id),
            SessionBooking::query()->lockForUpdate()->findOrFail($booking->id),
        ];
    }

    private function policy(string $field): TrainingPolicy
    {
        return TrainingPolicy::configured()
            ?? throw ValidationException::withMessages([$field => 'This training action requires an approved gym policy.']);
    }
}
