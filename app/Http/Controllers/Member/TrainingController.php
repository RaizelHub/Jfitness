<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\Member;
use App\Models\PrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\SessionBooking;
use App\Services\FulfillmentPolicy;
use App\Services\OfferingPricing;
use App\Services\RequestOffering;
use App\Services\TrainingBookings;
use App\Services\TrainingPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function index(Request $request): Response
    {
        $input = $request->validate(['tab' => ['nullable', Rule::in(['classes', 'personal', 'coaches', 'packages', 'bookings', 'history'])]]);
        $tab = $input['tab'] ?? 'classes';
        $member = $this->account($request);
        $canTransact = $member->archived_at === null && TrainingPolicy::configured() !== null;

        $data = match ($tab) {
            'coaches' => [
                'coaches' => CoachProfile::query()->where('active', true)->with(['services' => fn ($query) => $query->where('active', true)])
                    ->orderBy('name')->paginate(12)->withQueryString()
                    ->through(fn (CoachProfile $coach) => [...$coach->toArray(), 'has_photo' => $coach->photo_path !== null]),
            ],
            'packages' => [
                'packages' => PrepaidPackage::query()->whereHas('offering', fn ($offering) => $offering->available(OfferingPricing::businessDate()))
                    ->whereHas('services', fn ($services) => $services->where('active', true))
                    ->with(['offering', 'services' => fn ($services) => $services->where('active', true)])
                    ->latest('id')->paginate(12)->withQueryString(),
                'canBuy' => $canTransact && FulfillmentPolicy::configured() !== null,
            ],
            'bookings', 'history' => [
                'bookings' => SessionBooking::query()->where('member_id', $member->id)
                    ->with(['session.coach:id,name', 'session.service:id,name,kind', 'attendance.deduction'])
                    ->where(fn ($query) => $tab === 'bookings'
                        ? $query->where('status', 'reserved')->whereHas('session', fn ($session) => $session->where('starts_at', '>', now()))
                        : $query->where('status', '!=', 'reserved')->orWhereHas('session', fn ($session) => $session->where('starts_at', '<=', now())))
                    ->latest('id')->paginate(10)->withQueryString(),
                'balances' => $member->prepaidPackages()->withCount(['bookings as held' => fn ($query) => $query->where('status', 'reserved')])
                    ->latest('id')->paginate(10, pageName: 'balance_page')->withQueryString(),
            ],
            default => [
                'sessions' => $this->availableSessions()->whereHas('service', fn ($service) => $service->where('kind', $tab === 'personal' ? 'personal' : 'group'))
                    ->orderBy('starts_at')->paginate(12)->withQueryString(),
            ],
        };

        return Inertia::render('member/training/index', ['tab' => $tab, ...$data]);
    }

    public function session(Request $request, ScheduledSession $session): Response
    {
        $member = $this->account($request);
        $slot = $this->availableSessions()->whereKey($session->id)->firstOrFail();
        $current = $slot->bookings()->where('member_id', $member->id)->where('status', 'reserved')->first();

        return Inertia::render('member/training/session', [
            'session' => $slot,
            'bookingId' => $current?->id,
            'canReserve' => $member->archived_at === null && TrainingPolicy::configured() !== null
                && (int) $slot->getAttribute('occupied') < $slot->capacity,
        ]);
    }

    public function reserve(Request $request, ScheduledSession $session, TrainingBookings $bookings): RedirectResponse
    {
        $booking = $bookings->reserve($request->user(), $this->account($request), $session);

        return to_route('member.training.bookings.show', $booking);
    }

    public function booking(Request $request, SessionBooking $booking): Response
    {
        Gate::authorize('view', $booking);
        $booking->load(['session.coach:id,name', 'session.service:id,name,kind', 'package', 'attendance.deduction']);
        $policy = TrainingPolicy::configured();

        return Inertia::render('member/training/booking', [
            'booking' => $booking,
            'canCancel' => $booking->status === 'reserved' && ($policy?->canCancel(now(), $booking->session->starts_at) ?? false),
        ]);
    }

    public function cancel(Request $request, SessionBooking $booking, TrainingBookings $bookings): RedirectResponse
    {
        $bookings->cancel($request->user(), $booking);

        return to_route('member.training.bookings.show', $booking);
    }

    public function purchase(Request $request, PrepaidPackage $package, RequestOffering $purchases): RedirectResponse
    {
        $member = $this->account($request);
        Gate::authorize('requestOffering', $member);
        $data = $request->validate(['expected_price_cents' => ['required', 'integer', 'min:0']]);
        $purchase = $purchases->submit($member, $package->offering, 'base', (int) $data['expected_price_cents'], 'purchase');

        return to_route('member.payments.create', $purchase);
    }

    private function account(Request $request): Member
    {
        $member = $request->user()->member()->firstOrFail();
        Gate::authorize('view', $member);

        return $member;
    }

    /** @return Builder<ScheduledSession> */
    private function availableSessions(): Builder
    {
        return ScheduledSession::query()->whereNull('cancelled_at')->where('open', true)->where('starts_at', '>', now())
            ->whereHas('coach', fn ($coach) => $coach->where('active', true))
            ->whereHas('service', fn ($service) => $service->where('active', true))
            ->with(['coach:id,name', 'service:id,name,kind'])
            ->withCount(['bookings as occupied' => fn ($query) => $query->where('status', '!=', 'cancelled')]);
    }
}
