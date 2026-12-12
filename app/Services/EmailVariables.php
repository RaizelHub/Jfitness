<?php

namespace App\Services;

use App\Enums\EmailTemplate;
use App\Models\EmailDelivery;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Models\SessionBooking;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Password;

class EmailVariables
{
    public function __construct(private readonly ResendTemplateMail $mail) {}

    /** @return array<string, string|int>|null */
    public function resolve(EmailDelivery $delivery, User $user): ?array
    {
        $template = $delivery->template;
        if ($template === EmailTemplate::PasswordReset) {
            return $this->passwordReset($delivery, $user);
        }
        if (! $user->hasVerifiedEmail()) {
            return null;
        }

        $member = $user->member()->first();
        if ($member === null) {
            return null;
        }

        $source = $delivery->source_id;
        $variables = match ($template) {
            EmailTemplate::Welcome => ['MEMBER_NUMBER' => $member->number],
            EmailTemplate::PaymentConfirmed, EmailTemplate::PaymentRejected, EmailTemplate::DigitalReceipt => $this->payment($template, $member->id, $source),
            EmailTemplate::MembershipActivated, EmailTemplate::MembershipExpiring, EmailTemplate::MembershipExpired => $this->membership($template, $member->id, $member->number, $source),
            EmailTemplate::BookingConfirmed, EmailTemplate::BookingCancelled, EmailTemplate::SessionReminder => $this->booking($template, $member->id, $source, $delivery->context['reminder_label'] ?? null),
            default => null,
        };

        return $variables === null ? null : ['MEMBER_NAME' => $user->name, ...$variables];
    }

    /** @return array<string, string|int>|null */
    private function passwordReset(EmailDelivery $delivery, User $user): ?array
    {
        $token = $delivery->reset_token;
        $broker = config('fortify.passwords');
        if ($token === null || ! $this->mail->passwordRecoveryReady() || ! Password::broker($broker)->tokenExists($user, $token)) {
            return null;
        }

        $url = $this->mail->applicationUrl(route('password.reset', [
            'token' => $token, 'email' => $user->getEmailForPasswordReset(),
        ], absolute: false));
        if ($url === null) {
            return null;
        }

        return ['MEMBER_NAME' => $user->name, 'RESET_URL' => $url, 'EXPIRY_MINUTES' => (int) config("auth.passwords.$broker.expire")];
    }

    /** @return array<string, string>|null */
    private function payment(EmailTemplate $template, int $memberId, ?int $id): ?array
    {
        $payment = $id === null ? null : Payment::query()->with(['purchase', 'receipt'])->find($id);
        if ($payment === null || $payment->purchase->member_id !== $memberId) {
            return null;
        }

        $receipt = $payment->receipt;
        $reference = (string) ($payment->reference ?? '');
        if ($template === EmailTemplate::PaymentRejected) {
            if ($payment->status !== 'rejected' || $payment->verified_at === null) {
                return null;
            }

            return [
                'AMOUNT_SUBMITTED' => self::pesos($payment->amount_cents),
                'TRANSACTION_REFERENCE' => $reference,
                'SERVICE_NAME' => (string) ($payment->purchase->snapshot['offering']['name'] ?? ''),
                'PAYMENT_METHOD' => (string) ($payment->method_snapshot['name'] ?? ''),
                'REJECTED_AT' => self::manila($payment->verified_at),
                'REJECTION_REASON' => (string) ($payment->rejection_reason ?? ''),
            ];
        }

        if ($receipt === null || $payment->status !== 'confirmed' || $payment->purchase->status !== 'paid'
            || $receipt->purchase_request_id !== $payment->purchase_request_id || $receipt->amount_cents !== $payment->amount_cents) {
            return null;
        }

        $shared = [
            'MEMBER_NAME' => (string) ($receipt->snapshot['member']['name'] ?? ''),
            'MEMBER_NUMBER' => (string) ($receipt->snapshot['member']['number'] ?? ''),
            'RECEIPT_NUMBER' => $receipt->number,
            'PAYMENT_METHOD' => (string) ($receipt->snapshot['payment_method']['name'] ?? ''),
            'SERVICE_NAME' => (string) ($receipt->snapshot['offering']['name'] ?? ''),
            'AMOUNT_PAID' => self::pesos($receipt->amount_cents),
        ];

        $subtotal = max($payment->purchase->base_price_cents, $receipt->amount_cents);

        return $template === EmailTemplate::PaymentConfirmed
            ? [...$shared, 'CONFIRMED_AT' => self::manila($receipt->confirmed_at)]
            : [...$shared, 'TRANSACTION_REFERENCE' => $reference, 'ISSUED_AT' => self::manila($receipt->confirmed_at),
                'SUBTOTAL' => self::pesos($subtotal), 'DISCOUNT_AMOUNT' => self::pesos($subtotal - $receipt->amount_cents)];
    }

    /** @return array<string, string|int>|null */
    private function membership(EmailTemplate $template, int $memberId, string $number, ?int $id): ?array
    {
        $term = $id === null ? null : MembershipTerm::query()->find($id);
        if ($term === null || $term->member_id !== $memberId || ! self::membershipEligible($term, $template)) {
            return null;
        }
        $shared = ['MEMBER_NUMBER' => $number, 'MEMBERSHIP_PLAN' => (string) ($term->snapshot['offering']['name'] ?? '')];
        $expiration = ['EXPIRATION_DATE' => self::manila($term->expires_at)];

        return match ($template) {
            EmailTemplate::MembershipActivated => [...$shared, 'START_DATE' => self::manila($term->starts_at), 'END_DATE' => self::manila($term->expires_at)],
            EmailTemplate::MembershipExpiring => [...$shared, ...$expiration, 'DAYS_REMAINING' => self::daysRemaining($term)],
            default => [...$shared, ...$expiration],
        };
    }

    public static function membershipEligible(MembershipTerm $term, EmailTemplate $template): bool
    {
        $now = now();
        if ($term->service_type !== 'membership' || ! MembershipTerm::query()->whereKey($term->id)->confirmedAccess()->exists()
            || $term->starts_at->gt($now)) {
            return false;
        }

        if ($template === EmailTemplate::MembershipActivated) {
            return $term->expires_at->gt($now);
        }
        if ($template === EmailTemplate::MembershipExpiring && ($term->expires_at->lte($now) || self::daysRemaining($term) < 1)) {
            return false;
        }
        if ($template === EmailTemplate::MembershipExpired && $term->expires_at->gt($now)) {
            return false;
        }

        return ! MembershipTerm::query()->where('member_id', $term->member_id)->where('service_type', 'membership')
            ->whereKeyNot($term->id)->confirmedAccess()->activeAt($term->expires_at)->exists();
    }

    public static function daysRemaining(MembershipTerm $term): int
    {
        $today = now('Asia/Manila')->startOfDay();
        $expiry = $term->expires_at->setTimezone('Asia/Manila')->startOfDay();

        return (int) $today->diffInDays($expiry);
    }

    /** @return array<string, string>|null */
    private function booking(EmailTemplate $template, int $memberId, ?int $id, mixed $label): ?array
    {
        $booking = $id === null ? null : SessionBooking::query()->where('member_id', $memberId)->with('session')->find($id);
        if ($booking === null || ($template === EmailTemplate::BookingCancelled) !== ($booking->status === 'cancelled')) {
            return null;
        }
        $session = $booking->session;
        $local = $session->starts_at->setTimezone('Asia/Manila');
        $variables = [
            'SESSION_NAME' => $session->title,
            'SESSION_MONTH' => $local->format('M'),
            'SESSION_DAY' => $local->format('j'),
            'SESSION_DATE' => $local->format('l, F j, Y'),
            'SESSION_TIME' => $local->format('g:i A').' Manila time',
            'BOOKING_REFERENCE' => (string) $booking->id,
        ];
        if ($template === EmailTemplate::SessionReminder) {
            if ($booking->status !== 'reserved' || $session->cancelled_at !== null || $session->starts_at->lte(now()) || ! is_string($label) || trim($label) === '') {
                return null;
            }
            $variables['REMINDER_LABEL'] = $label;
        }
        if ($template === EmailTemplate::BookingCancelled) {
            $variables['CANCELLATION_REASON'] = '';
        }

        return $variables;
    }

    private static function manila(DateTimeInterface $at): string
    {
        return CarbonImmutable::instance($at)->setTimezone('Asia/Manila')->format('M j, Y, g:i A').' Manila time';
    }

    private static function pesos(int $cents): string
    {
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) intdiv($cents, 100));

        return '₱'.$whole.'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
