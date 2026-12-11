<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Promotion;
use App\Models\ServiceOffering;
use Illuminate\Support\Collection;

class OfferingPricing
{
    public static function businessDate(): string
    {
        return now(config('app.business_timezone'))->toDateString();
    }

    /** @return Collection<int, int> */
    public function approvedCategories(Member $member): Collection
    {
        return $member->verifications()->where('status', 'approved')
            ->whereHas('category', fn ($categories) => $categories->where('active', true))
            ->where(fn ($reviews) => $reviews->where('identification_checked', true)
                ->orWhereHas('category', fn ($categories) => $categories->where('requires_identification', false)))
            ->pluck('rate_category_id');
    }

    public function promotionalPrice(ServiceOffering $offering, Promotion $promotion): ?int
    {
        $base = $offering->base_price_cents;
        $value = $promotion->discount_value;

        return match ($promotion->discount_type) {
            'fixed' => $value > 0 && $value <= $base ? $base - $value : null,
            'percentage' => $value > 0 && $value <= 10000
                ? $base - intdiv($base * $value + 5000, 10000)
                : null,
            default => null,
        };
    }

    /**
     * @return array<string, array{label: string, price_cents: int, rate_category_id?: int, promotion_id?: int, terms?: array<string, mixed>}>
     */
    public function options(ServiceOffering $offering, Member $member, ?string $businessDate = null): array
    {
        $approved = $this->approvedCategories($member);
        $options = ['base' => ['label' => 'Base price', 'price_cents' => $offering->base_price_cents]];

        foreach ($offering->rates()->with('category')->whereIn('rate_category_id', $approved)->get() as $rate) {
            $options['rate:'.$rate->rate_category_id] = [
                'label' => $rate->category->name.' rate',
                'price_cents' => $rate->price_cents,
                'rate_category_id' => $rate->rate_category_id,
                'terms' => ['name' => $rate->category->name, 'price_cents' => $rate->price_cents],
            ];
        }

        $promotions = $offering->promotions()->available($businessDate ?? self::businessDate())
            ->where(fn ($query) => $query->whereNull('rate_category_id')->orWhereIn('rate_category_id', $approved))
            ->with('category')->get();

        foreach ($promotions as $promotion) {
            $total = $this->promotionalPrice($offering, $promotion);

            if ($total !== null) {
                $options['promotion:'.$promotion->id] = [
                    'label' => $promotion->name,
                    'price_cents' => $total,
                    'promotion_id' => $promotion->id,
                    'terms' => [
                        ...$promotion->only(['name', 'discount_type', 'discount_value', 'starts_on', 'ends_on', 'rate_category_id']),
                        'required_category' => $promotion->category?->name,
                    ],
                ];
            }
        }

        return $options;
    }
}
