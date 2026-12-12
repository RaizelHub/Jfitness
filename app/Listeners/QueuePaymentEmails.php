<?php

namespace App\Listeners;

use App\Enums\EmailTemplate;
use App\Events\PaymentReviewed;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Services\ResendTemplateMail;
use App\Services\TransactionalEmails;
use Illuminate\Support\Facades\Log;
use Throwable;

class QueuePaymentEmails
{
    public function __construct(private readonly TransactionalEmails $emails) {}

    public function handle(PaymentReviewed $event): void
    {
        if (! ResendTemplateMail::usesResend(config('mail.default'))) {
            return;
        }

        try {
            $payment = Payment::query()->with(['purchase.member.user', 'receipt'])->find($event->paymentId);
            if ($payment === null) {
                return;
            }
            $user = $payment->purchase->member->user;
            if ($payment->status === 'rejected') {
                $this->emails->enqueue(EmailTemplate::PaymentRejected, $user, $payment->id);

                return;
            }
            if ($payment->status !== 'confirmed' || $payment->receipt === null) {
                return;
            }

            $notice = EmailTemplate::tryFrom(config('services.resend.payment_notice'));
            if (in_array($notice, [EmailTemplate::DigitalReceipt, EmailTemplate::PaymentConfirmed], true)) {
                $this->emails->enqueue($notice, $user, $payment->id, occurrence: 'payment-acknowledgment');
            }

            $termId = $payment->receipt->membership_term_id;
            $term = $termId === null ? null : MembershipTerm::query()->find($termId);
            if ($term !== null) {
                $this->emails->membershipActivated($term);
            }
        } catch (Throwable) {
            Log::warning('Could not prepare payment review emails.');
        }
    }
}
