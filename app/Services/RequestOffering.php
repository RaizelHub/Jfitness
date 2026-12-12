<?php

namespace App\Services;

use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\ServiceOffering;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestOffering
{
    public function __construct(private readonly OfferingPricing $pricing) {}

    public function submit(Member $member, ServiceOffering $offering, string $priceOption, int $expectedPrice, string $purpose): PurchaseRequest
    {
        return DB::transaction(function () use ($member, $offering, $priceOption, $expectedPrice, $purpose): PurchaseRequest {
            $account = Member::query()->lockForUpdate()->findOrFail($member->id);
            $businessDate = OfferingPricing::businessDate();
            $record = ServiceOffering::query()->available($businessDate)->lockForUpdate()->find($offering->id);

            abort_if($account->archived_at !== null, 403);

            if ($record === null) {
                throw ValidationException::withMessages(['price_option' => 'This offering is no longer available.']);
            }

            if ($purpose === 'renewal' && ($record->type !== 'membership' || ! $account->terms()->where('service_offering_id', $record->id)->exists())) {
                throw ValidationException::withMessages(['purpose' => 'Renewal requires a previous membership for this plan.']);
            }

            $training = $record->type === ServiceOffering::TRAINING_PACKAGE;
            $packageSnapshot = $training ? TrainingPackages::quote($record) : null;
            $price = $training
                ? ($priceOption === 'base' ? ['label' => 'Package price', 'price_cents' => $record->base_price_cents] : null)
                : ($this->pricing->options($record, $account, $businessDate)[$priceOption] ?? null);

            if ($price === null || $price['price_cents'] !== $expectedPrice) {
                throw ValidationException::withMessages(['price_option' => 'This price is no longer available. Refresh the offering and select a current price.']);
            }

            $pending = $account->purchaseRequests()->where('service_offering_id', $record->id)->where('status', 'pending_payment')->first();

            if ($pending !== null) {
                throw ValidationException::withMessages(['price_option' => 'A request for this offering is already pending payment.']);
            }

            $purchase = new PurchaseRequest;
            $purchase->forceFill([
                'service_offering_id' => $record->id,
                'rate_category_id' => $price['rate_category_id'] ?? null,
                'promotion_id' => $price['promotion_id'] ?? null,
                'purpose' => $purpose,
                'status' => 'pending_payment',
                'base_price_cents' => $record->base_price_cents,
                'total_cents' => $price['price_cents'],
                'snapshot' => [
                    ...($packageSnapshot === null ? [] : ['training_package' => $packageSnapshot]),
                    'offering' => $record->only(['name', 'description', 'type', 'base_price_cents', 'duration', 'duration_unit', 'benefits', 'entry_privileges']),
                    'price_option' => $priceOption,
                    'price_label' => $price['label'],
                    'price_terms' => $price['terms'] ?? null,
                    'total_cents' => $price['price_cents'],
                    'currency' => 'PHP',
                    'business_date' => $businessDate,
                ],
            ]);
            $account->purchaseRequests()->save($purchase);

            return $purchase;
        }, attempts: 3);
    }
}
