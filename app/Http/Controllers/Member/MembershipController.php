<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\SubmitPurchaseRequest;
use App\Models\Member;
use App\Models\MemberRateVerification;
use App\Models\Promotion;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Services\MembershipStatus;
use App\Services\OfferingPricing;
use App\Services\RequestOffering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MembershipController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $member = $this->account($request);

        return Inertia::render('member/home', [
            'memberNumber' => $member->number,
            'membershipStatus' => MembershipStatus::for($member),
            'visitCount' => $member->gymVisits()->count(),
            'recentVisits' => $member->gymVisits()->latest('checked_in_at')->latest('id')->limit(3)->get(['id', 'checked_in_at', 'business_date']),
        ]);
    }

    public function index(Request $request, OfferingPricing $pricing): Response
    {
        $member = $this->account($request);
        $data = $request->validate(['tab' => ['nullable', Rule::in(['overview', 'plans', 'passes', 'promotions', 'rates', 'history'])]]);
        $tab = $data['tab'] ?? 'overview';
        $date = OfferingPricing::businessDate();
        $page = ['tab' => $tab, 'memberNumber' => $member->number];

        $content = match ($tab) {
            'plans', 'passes' => [
                'offerings' => ServiceOffering::query()->available($date)
                    ->where('type', $tab === 'plans' ? 'membership' : 'day_pass')
                    ->orderBy('name')->paginate(12)->withQueryString(),
            ],
            'promotions' => [
                'promotions' => Promotion::query()->available($date)
                    ->where(fn ($query) => $query->whereNull('rate_category_id')->orWhereIn('rate_category_id', $pricing->approvedCategories($member)))
                    ->whereHas('offerings', fn ($offerings) => $offerings->gymAccess()->available($date)
                        ->where(fn ($eligible) => $eligible->where('promotions.discount_type', 'percentage')
                            ->orWhereColumn('service_offerings.base_price_cents', '>=', 'promotions.discount_value')))
                    ->with(['offerings' => fn ($offerings) => $offerings->gymAccess()->available($date)])
                    ->orderBy('ends_on')->paginate(12)->withQueryString()
                    ->through(fn (Promotion $promotion) => [
                        ...$promotion->only(['id', 'name', 'description', 'starts_on', 'ends_on', 'discount_type', 'discount_value']),
                        'offerings' => $promotion->offerings->filter(fn (ServiceOffering $offering) => $pricing->promotionalPrice($offering, $promotion) !== null)
                            ->map(fn (ServiceOffering $offering) => $offering->only(['id', 'name']))->values(),
                    ]),
            ],
            'rates' => [
                'categories' => RateCategory::query()->where('active', true)
                    ->orWhereIn('id', $member->verifications()->select('rate_category_id'))->orderBy('name')->get(),
                'reviews' => $member->verifications()->get(['id', 'rate_category_id', 'status', 'reviewed_at', 'rejection_reason']),
            ],
            'history' => ['terms' => $member->terms()->latest('starts_at')->paginate(10)->withQueryString()],
            default => [
                'membershipStatus' => MembershipStatus::for($member),
                'currentTerm' => $member->terms()->activeAt(now())->latest('expires_at')->first()
                    ?? $member->terms()->where('starts_at', '>', now())->oldest('starts_at')->first()
                    ?? $member->terms()->latest('expires_at')->first(),
                'activePasses' => $member->entitlements()->where('service_type', 'day_pass')->activeAt(now())->oldest('expires_at')->get(),
                'purchases' => $member->purchaseRequests()->whereIn('service_offering_id', ServiceOffering::query()->gymAccess()->select('id'))
                    ->latest('id')->paginate(10)->withQueryString(),
            ],
        };

        return Inertia::render('member/membership/index', [...$page, ...$content]);
    }

    public function offering(Request $request, ServiceOffering $offering, OfferingPricing $pricing): Response
    {
        $member = $this->account($request);
        $date = OfferingPricing::businessDate();
        $record = ServiceOffering::query()->gymAccess()->available($date)->findOrFail($offering->id);

        return Inertia::render('member/membership/offering', [
            'offering' => $record,
            'prices' => $pricing->options($record, $member, $date),
            'canRenew' => $record->type === 'membership' && $member->terms()->where('service_offering_id', $record->id)->exists(),
            'pending' => $member->purchaseRequests()->where('service_offering_id', $record->id)->where('status', 'pending_payment')->exists(),
        ]);
    }

    public function purchase(SubmitPurchaseRequest $request, ServiceOffering $offering, RequestOffering $purchases): RedirectResponse
    {
        abort_if($offering->type === ServiceOffering::TRAINING_PACKAGE, 404);
        $purchases->submit(
            $this->account($request),
            $offering,
            $request->validated('price_option'),
            (int) $request->validated('expected_price_cents'),
            $request->validated('purpose'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Request submitted and pending payment.']);

        return to_route('member.membership.index');
    }

    public function eligibility(Request $request, RateCategory $category): RedirectResponse
    {
        $member = $this->account($request);
        Gate::authorize('requestOffering', $member);

        DB::transaction(function () use ($member, $category): void {
            $account = Member::query()->lockForUpdate()->findOrFail($member->id);
            $rate = RateCategory::query()->lockForUpdate()->findOrFail($category->id);
            abort_if($account->archived_at !== null || ! $rate->active, 403);

            $review = $account->verifications()->where('rate_category_id', $rate->id)->first() ?? new MemberRateVerification;

            if ($review->exists && $review->status !== 'rejected') {
                throw ValidationException::withMessages(['eligibility' => 'This rate already has an open request or an approval.']);
            }

            $review->forceFill([
                'rate_category_id' => $rate->id,
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
                'identification_checked' => false,
            ]);
            $account->verifications()->save($review);
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Eligibility request submitted.']);

        return to_route('member.membership.index', ['tab' => 'rates']);
    }

    private function account(Request $request): Member
    {
        $member = $request->user()->member()->firstOrFail();
        Gate::authorize('view', $member);

        return $member;
    }
}
