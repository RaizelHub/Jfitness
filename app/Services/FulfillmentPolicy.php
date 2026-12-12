<?php

namespace App\Services;

use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Support\DisposableDatabase;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final readonly class FulfillmentPolicy
{
    private function __construct(
        private string $cutoff,
        public string $reference,
    ) {}

    public static function configured(): ?self
    {
        $mode = config('payments.fulfillment.mode');
        $cutoff = config('payments.fulfillment.business_cutoff');

        if (! is_string($cutoff) || ! preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $cutoff)) {
            return null;
        }

        if ($mode === 'synthetic') {
            return DisposableDatabase::configured() ? new self($cutoff, 'synthetic-test-only') : null;
        }

        $approval = config('payments.fulfillment.approval_reference');
        $supported = [
            'initial_purchase' => 'start_on_confirmation',
            'early_renewal' => 'extend_from_plan_expiry',
            'expired_renewal' => 'restart_on_confirmation',
            'day_pass' => 'start_on_confirmation',
            'month_end' => 'clamp_to_last_day',
        ];

        if ($mode !== 'approved' || ! is_string($approval) || trim($approval) === '') {
            return null;
        }

        foreach ($supported as $key => $rule) {
            if (config('payments.fulfillment.'.$key) !== $rule) {
                return null;
            }
        }

        return new self($cutoff, trim($approval));
    }

    public function businessDate(CarbonImmutable $confirmedAt): string
    {
        $local = $confirmedAt->setTimezone('Asia/Manila');

        return ($local->format('H:i') < $this->cutoff ? $local->subDay() : $local)->toDateString();
    }

    /** @return array{service_type: string, starts_at: CarbonImmutable, expires_at: CarbonImmutable} */
    public function period(PurchaseRequest $purchase, Member $member, CarbonImmutable $confirmedAt): array
    {
        $offering = $purchase->snapshot['offering'] ?? [];
        $type = $offering['type'] ?? null;
        $duration = $offering['duration'] ?? null;
        $unit = $offering['duration_unit'] ?? null;

        if (! in_array($type, ['membership', 'day_pass'], true)
            || ! is_int($duration) || $duration < 1 || $duration > 65535
            || ! in_array($unit, ['hours', 'days', 'weeks', 'months'], true)) {
            throw ValidationException::withMessages(['decision' => 'The saved offering terms are incomplete. Review the purchase request.']);
        }

        $start = $confirmedAt;

        if ($purchase->purpose === 'renewal') {
            $last = $member->terms()->where('service_offering_id', $purchase->service_offering_id)->latest('expires_at')->lockForUpdate()->first();

            if ($type !== 'membership' || $last === null) {
                throw ValidationException::withMessages(['decision' => 'This renewal requires a prior term for the same plan.']);
            }

            if ($last->expires_at->gt($start)) {
                $start = $last->expires_at;
            }
        }

        return [
            'service_type' => $type,
            'starts_at' => $start->utc(),
            'expires_at' => self::expiry($start, $duration, $unit),
        ];
    }

    public static function expiry(CarbonImmutable $start, int $duration, string $unit): CarbonImmutable
    {
        $local = $start->setTimezone('Asia/Manila');
        $end = match ($unit) {
            'hours' => $local->addHours($duration),
            'days' => $local->addDays($duration),
            'weeks' => $local->addWeeks($duration),
            'months' => $local->addMonthsNoOverflow($duration),
            default => throw new InvalidArgumentException('Unsupported fulfillment duration unit.'),
        };

        return $end->utc();
    }
}
