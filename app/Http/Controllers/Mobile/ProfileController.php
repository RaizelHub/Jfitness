<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Resources\Mobile\ProfileResource;
use App\Http\Resources\Mobile\PurchaseResource;
use App\Http\Responses\MobileResponse;
use App\Models\GymVisit;
use App\Models\Payment;
use App\Models\ScheduledSession;
use App\Services\GymEntry;
use App\Services\MembershipStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function profile(Request $request): ProfileResource
    {
        return new ProfileResource(MobileMember::account($request));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $member = MobileMember::account($request);
        $now = now();
        $pending = $member->purchaseRequests()->with('latestPayment')->where('status', 'pending_payment')->latest('id')->first();
        $payment = Payment::query()->whereHas('purchase', fn ($purchase) => $purchase->where('member_id', $member->id))
            ->latest('id')->first();

        return MobileResponse::data([
            'profile' => new ProfileResource($member),
            'membership_status' => MembershipStatus::for($member),
            'current_membership' => GymEntry::displayMembership($member, $now),
            'prepaid_sessions_remaining' => (int) $member->prepaidPackages()
                ->where('starts_at', '<=', $now)->where('expires_at', '>', $now)->sum('credits_remaining'),
            'upcoming_bookings' => ScheduledSession::query()->where('starts_at', '>', $now)->whereNull('cancelled_at')
                ->whereHas('bookings', fn ($bookings) => $bookings->where('member_id', $member->id)->where('status', 'reserved'))
                ->oldest('starts_at')->oldest('id')->limit(3)->get(['id', 'title', 'starts_at']),
            'pending_request' => $pending === null ? null : new PurchaseResource($pending),
            'latest_payment' => $payment?->only(['purchase_request_id', 'status', 'amount_cents', 'created_at']),
            'visit_count' => $member->gymVisits()->count(),
            'recent_visits' => $member->gymVisits()->latest('checked_in_at')->latest('id')->limit(3)->get()
                ->map(fn (GymVisit $visit) => $visit->only(['checked_in_at', 'business_date'])),
        ]);
    }
}
