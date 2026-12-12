<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class TrainingEvent implements ShouldDispatchAfterCommit
{
    private function __construct(
        public string $type,
        public int $memberId,
        public ?int $bookingId = null,
        public ?int $prepaidPackageId = null,
    ) {}

    public static function bookingConfirmed(int $memberId, int $bookingId): self
    {
        return new self('booking_confirmed', $memberId, bookingId: $bookingId);
    }

    public static function bookingCancelled(int $memberId, int $bookingId): self
    {
        return new self('booking_cancelled', $memberId, bookingId: $bookingId);
    }

    public static function sessionReminderDue(int $memberId, int $bookingId): self
    {
        return new self('session_reminder_due', $memberId, bookingId: $bookingId);
    }

    public static function attendanceConfirmed(int $memberId, int $bookingId): self
    {
        return new self('attendance_confirmed', $memberId, bookingId: $bookingId);
    }

    public static function packageActivated(int $memberId, int $prepaidPackageId): self
    {
        return new self('training_package_activated', $memberId, prepaidPackageId: $prepaidPackageId);
    }
}
