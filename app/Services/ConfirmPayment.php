<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Events\PaymentReviewed;
use App\Models\Member;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Models\PurchaseRequest;
use App\Models\Receipt;
use App\Models\ServiceOffering;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmPayment
{
    public function __construct(private readonly TrainingPackages $training) {}

    public function confirm(Payment $payment, User $admin): Receipt
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        $memberId = $payment->purchase->member_id;

        return DB::transaction(function () use ($payment, $admin, $memberId): Receipt {
            [$member, $purchase, $record] = $this->lockRecords($payment, $memberId);

            if ($record->status === 'confirmed') {
                return $record->receipt()->lockForUpdate()->firstOrFail();
            }

            $this->ensurePending($purchase, $record);

            if ($member->archived_at !== null) {
                throw ValidationException::withMessages(['decision' => 'This member account is archived.']);
            }
            $policy = FulfillmentPolicy::configured();

            if ($policy === null) {
                throw ValidationException::withMessages(['decision' => 'An approved fulfillment policy is required before confirming payments.']);
            }

            if ($record->amount_cents !== $purchase->total_cents) {
                throw ValidationException::withMessages(['decision' => 'The payment amount does not match the stored purchase quote.']);
            }

            $confirmedAt = now();
            $termId = null;
            $packageId = null;
            if (($purchase->snapshot['offering']['type'] ?? null) === ServiceOffering::TRAINING_PACKAGE) {
                $package = $this->training->activate($purchase, $member, $confirmedAt);
                $packageId = $package->id;
                $startsAt = $package->starts_at;
                $expiresAt = $package->expires_at;
            } else {
                $period = $policy->period($purchase, $member, $confirmedAt);
                $term = new MembershipTerm;
                $term->forceFill([
                    ...$period,
                    'purchase_request_id' => $purchase->id,
                    'service_offering_id' => $purchase->service_offering_id,
                    'snapshot' => $purchase->snapshot,
                ]);
                $member->entitlements()->save($term);
                $termId = $term->id;
                $startsAt = $period['starts_at'];
                $expiresAt = $period['expires_at'];
            }

            $receipt = new Receipt;
            $receipt->forceFill([
                'payment_id' => $record->id,
                'purchase_request_id' => $purchase->id,
                'membership_term_id' => $termId,
                'member_prepaid_package_id' => $packageId,
                'number' => 'JF-R-'.str_pad((string) $record->id, 8, '0', STR_PAD_LEFT),
                'amount_cents' => $record->amount_cents,
                'confirmed_at' => $confirmedAt,
                'business_date' => $policy->businessDate($confirmedAt),
                'snapshot' => [
                    'member' => ['number' => $member->number, 'name' => $member->user->name],
                    'offering' => $purchase->snapshot['offering'],
                    'purpose' => $purchase->purpose,
                    'payment_method' => $record->method_snapshot,
                    'verifier' => ['id' => $admin->id, 'name' => $admin->name],
                    'period' => [
                        'starts_at' => $startsAt->toIso8601String(),
                        'expires_at' => $expiresAt->toIso8601String(),
                    ],
                    'currency' => 'PHP',
                    'fulfillment_policy' => $policy->reference,
                ],
            ])->save();

            $record->forceFill(['status' => 'confirmed', 'verified_by' => $admin->id, 'verified_at' => $confirmedAt])->save();
            $purchase->forceFill(['status' => 'paid'])->save();
            PaymentHistory::record($record, $admin);
            event(new PaymentReviewed($record->id));

            return $receipt;
        }, attempts: 3);
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        $memberId = $payment->purchase->member_id;

        DB::transaction(function () use ($payment, $admin, $reason, $memberId): void {
            [, $purchase, $record] = $this->lockRecords($payment, $memberId);
            $this->ensurePending($purchase, $record);

            $record->forceFill([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ])->save();
            PaymentHistory::record($record, $admin, $reason);
            event(new PaymentReviewed($record->id));
        }, attempts: 3);
    }

    /** @return array{Member, PurchaseRequest, Payment} */
    private function lockRecords(Payment $payment, int $memberId): array
    {
        $member = Member::query()->lockForUpdate()->findOrFail($memberId);
        $purchase = PurchaseRequest::query()->lockForUpdate()->findOrFail($payment->purchase_request_id);
        $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);

        return [$member, $purchase, $record];
    }

    private function ensurePending(PurchaseRequest $purchase, Payment $payment): void
    {
        if ($purchase->status !== 'pending_payment' || $payment->status !== 'pending') {
            throw ValidationException::withMessages(['decision' => 'This payment is no longer eligible for a decision.']);
        }
    }
}
