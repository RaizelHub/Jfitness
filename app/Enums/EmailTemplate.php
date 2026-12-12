<?php

namespace App\Enums;

enum EmailTemplate: string
{
    case Verification = 'verification';
    case Welcome = 'welcome';
    case PasswordReset = 'password-reset';
    case PaymentConfirmed = 'payment-confirmed';
    case PaymentRejected = 'payment-rejected';
    case MembershipActivated = 'membership-activated';
    case MembershipExpiring = 'membership-expiring';
    case MembershipExpired = 'membership-expired';
    case BookingConfirmed = 'booking-confirmed';
    case BookingCancelled = 'booking-cancelled';
    case SessionReminder = 'session-reminder';
    case DigitalReceipt = 'digital-receipt';

    /** @return array<string, 'string'|'number'> */
    public function contract(): array
    {
        $booking = ['SESSION_NAME', 'SESSION_MONTH', 'SESSION_DAY', 'SESSION_DATE', 'SESSION_TIME', 'BOOKING_REFERENCE'];
        $membership = ['MEMBER_NUMBER', 'MEMBERSHIP_PLAN'];

        $keys = match ($this) {
            self::Verification => ['OTP_CODE', 'EXPIRY_MINUTES'],
            self::Welcome => ['MEMBER_NUMBER'],
            self::PasswordReset => ['RESET_URL', 'EXPIRY_MINUTES'],
            self::PaymentConfirmed => ['AMOUNT_PAID', 'RECEIPT_NUMBER', 'MEMBER_NUMBER', 'SERVICE_NAME', 'PAYMENT_METHOD', 'CONFIRMED_AT'],
            self::PaymentRejected => ['AMOUNT_SUBMITTED', 'TRANSACTION_REFERENCE', 'SERVICE_NAME', 'PAYMENT_METHOD', 'REJECTED_AT', 'REJECTION_REASON'],
            self::MembershipActivated => [...$membership, 'START_DATE', 'END_DATE'],
            self::MembershipExpiring => [...$membership, 'DAYS_REMAINING', 'EXPIRATION_DATE'],
            self::MembershipExpired => [...$membership, 'EXPIRATION_DATE'],
            self::BookingConfirmed => $booking,
            self::BookingCancelled => [...$booking, 'CANCELLATION_REASON'],
            self::SessionReminder => ['REMINDER_LABEL', ...$booking],
            self::DigitalReceipt => ['MEMBER_NUMBER', 'RECEIPT_NUMBER', 'TRANSACTION_REFERENCE', 'PAYMENT_METHOD', 'ISSUED_AT',
                'SERVICE_NAME', 'SUBTOTAL', 'DISCOUNT_AMOUNT', 'AMOUNT_PAID'],
        };

        return [...array_fill_keys(['MEMBER_NAME', ...$keys], 'string'),
            ...array_fill_keys(array_intersect($keys, ['EXPIRY_MINUTES', 'DAYS_REMAINING']), 'number')];
    }

    public function configKey(): string
    {
        return str_replace('-', '_', $this->value);
    }
}
