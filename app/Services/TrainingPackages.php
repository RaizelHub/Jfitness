<?php

namespace App\Services;

use App\Events\TrainingEvent;
use App\Models\Member;
use App\Models\MemberPrepaidPackage;
use App\Models\PurchaseRequest;
use App\Models\ServiceOffering;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class TrainingPackages
{
    /** @return array<string, mixed> */
    public static function quote(ServiceOffering $offering): array
    {
        $training = TrainingPolicy::configured();
        $package = $offering->prepaidPackage()->first();
        $services = $package?->services()->where('active', true)->get(['training_services.id', 'training_services.name']);

        if ($training === null || FulfillmentPolicy::configured() === null || $package === null || $services === null || $services->isEmpty()) {
            throw ValidationException::withMessages(['price_option' => 'This training package is currently unavailable for purchase.']);
        }

        return [
            'id' => $package->id,
            'credits' => $package->credits,
            'services' => $services->map(fn ($service) => $service->only(['id', 'name']))->all(),
        ];
    }

    public function activate(PurchaseRequest $purchase, Member $member, CarbonImmutable $confirmedAt): MemberPrepaidPackage
    {
        $policy = TrainingPolicy::configured();
        $offering = $purchase->snapshot['offering'] ?? [];
        $package = $purchase->snapshot['training_package'] ?? [];
        $duration = $offering['duration'] ?? null;
        $unit = $offering['duration_unit'] ?? null;
        $id = $package['id'] ?? null;
        $credits = $package['credits'] ?? null;
        $services = $package['services'] ?? null;

        if ($policy === null || $purchase->purpose !== 'purchase'
            || ! is_int($id) || ! is_int($credits) || $credits < 1
            || ! is_array($services) || $services === []
            || ! is_int($duration) || $duration < 1 || $duration > 65535
            || ! in_array($unit, ['hours', 'days', 'weeks', 'months'], true)) {
            throw ValidationException::withMessages(['decision' => 'An approved training policy and saved package terms are required to confirm this payment.']);
        }

        $balance = MemberPrepaidPackage::create([
            'member_id' => $member->id,
            'prepaid_package_id' => $id,
            'purchase_request_id' => $purchase->id,
            'credits_granted' => $credits,
            'credits_remaining' => $credits,
            'starts_at' => $confirmedAt->utc(),
            'expires_at' => FulfillmentPolicy::expiry($confirmedAt, $duration, $unit),
            'snapshot' => ['name' => $offering['name'], 'services' => $services, 'policy_reference' => $policy->reference],
        ]);

        event(TrainingEvent::packageActivated($member->id, $balance->id));

        return $balance;
    }
}
