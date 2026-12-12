<?php

namespace App\Listeners;

use App\Enums\EmailTemplate;
use App\Events\TrainingEvent;
use App\Models\SessionBooking;
use App\Services\ResendTemplateMail;
use App\Services\TransactionalEmails;
use Illuminate\Support\Facades\Log;
use Throwable;

class QueueBookingEmails
{
    public function __construct(private readonly TransactionalEmails $emails) {}

    public function handle(TrainingEvent $event): void
    {
        if ($event->bookingId === null || ! ResendTemplateMail::usesResend(config('mail.default'))) {
            return;
        }
        $template = match ($event->type) {
            'booking_confirmed' => EmailTemplate::BookingConfirmed,
            'booking_cancelled' => EmailTemplate::BookingCancelled,
            default => null,
        };
        if ($template === null) {
            return;
        }

        try {
            $booking = SessionBooking::query()->where('member_id', $event->memberId)->with('member.user')->find($event->bookingId);
            if ($booking !== null) {
                $this->emails->enqueue($template, $booking->member->user, $booking->id);
            }
        } catch (Throwable) {
            Log::warning('Could not prepare a booking email.', ['template' => $template->value]);
        }
    }
}
