<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Requests\Membership\SubmitPurchaseRequest;
use App\Http\Requests\Mobile\PageRequest;
use App\Http\Resources\Mobile\OfferingResource;
use App\Http\Resources\Mobile\PurchaseResource;
use App\Http\Resources\Mobile\TermResource;
use App\Http\Responses\MobileResponse;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Services\GymEntry;
use App\Services\MembershipStatus;
use App\Services\OfferingPricing;
use App\Services\RequestOffering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MembershipController extends Controller
{
    public function rates(Request $request, OfferingPricing $pricing): JsonResponse
    {
        $approved = $pricing->approvedCategories(MobileMember::account($request));

        return MobileResponse::data([
            'currency' => 'PHP',
            'advertised_rates' => config('jfitness.gym_rates'),
            'categories' => RateCategory::query()->where('active', true)->orderBy('name')->orderBy('id')->get()
                ->map(fn (RateCategory $category) => [
                    ...$category->only(['id', 'name', 'description', 'requires_identification']),
                    'approved' => $approved->containsStrict($category->id),
                ]),
        ]);
    }

    public function offerings(PageRequest $request): AnonymousResourceCollection
    {
        return OfferingResource::collection(ServiceOffering::query()->gymAccess()->available(OfferingPricing::businessDate())
            ->orderBy('name')->orderBy('id')->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function offering(Request $request, string $offering, OfferingPricing $pricing): JsonResponse
    {
        $member = MobileMember::account($request);
        $date = OfferingPricing::businessDate();
        $record = ServiceOffering::query()->gymAccess()->available($date)->findOrFail($offering);

        return MobileResponse::data([
            'offering' => new OfferingResource($record),
            'prices' => $pricing->options($record, $member, $date),
            'currency' => 'PHP',
            'can_renew' => $record->type === 'membership' && $member->terms()->where('service_offering_id', $record->id)->exists(),
            'pending' => $member->purchaseRequests()->where('service_offering_id', $record->id)->where('status', 'pending_payment')->exists(),
        ]);
    }

    public function membership(Request $request): JsonResponse
    {
        $member = MobileMember::account($request);
        $now = now();

        return MobileResponse::data([
            'status' => MembershipStatus::for($member),
            'current_membership' => GymEntry::displayMembership($member, $now),
            'active_passes' => TermResource::collection($member->entitlements()->confirmedAccess()->where('service_type', 'day_pass')->activeAt($now)->oldest('expires_at')->get()),
        ]);
    }

    public function history(PageRequest $request): AnonymousResourceCollection
    {
        return TermResource::collection(MobileMember::account($request)->entitlements()->confirmedAccess()
            ->latest('starts_at')->latest('id')->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function requests(PageRequest $request): AnonymousResourceCollection
    {
        return PurchaseResource::collection(MobileMember::account($request)->purchaseRequests()->with('latestPayment')->latest('id')
            ->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function purchase(SubmitPurchaseRequest $request, ServiceOffering $offering, RequestOffering $purchases): JsonResponse
    {
        abort_if($offering->type === ServiceOffering::TRAINING_PACKAGE, 404);

        $record = $purchases->submit(
            MobileMember::account($request),
            $offering,
            $request->validated('price_option'),
            (int) $request->validated('expected_price_cents'),
            $request->validated('purpose'),
        );

        return (new PurchaseResource($record))->response()->setStatusCode(201);
    }
}
