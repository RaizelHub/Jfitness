<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Requests\Mobile\PageRequest;
use App\Http\Resources\Mobile\BookingResource;
use App\Http\Resources\Mobile\PrepaidBalanceResource;
use App\Http\Resources\Mobile\SessionResource;
use App\Http\Responses\MobileResponse;
use App\Models\ScheduledSession;
use App\Models\SessionBooking;
use App\Services\TrainingBookings;
use App\Services\TrainingPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TrainingController extends Controller
{
    private const BOOKING_RELATIONS = ['session.service:id,name,kind', 'attendance.deduction'];

    public function sessions(PageRequest $request): AnonymousResourceCollection
    {
        $kind = $request->validated('kind');

        return SessionResource::collection($this->schedule()
            ->when($kind, fn (Builder $sessions) => $sessions->whereHas('service', fn ($services) => $services->where('kind', $kind)))
            ->oldest('starts_at')->oldest('id')->paginate($request->size())->appends($request->safe()->only(['per_page', 'kind'])));
    }

    public function session(Request $request, string $session): JsonResponse
    {
        $slot = $this->schedule()->findOrFail($session);
        $booking = $slot->bookings()->where('member_id', MobileMember::account($request)->id)->where('status', 'reserved')->first();

        return MobileResponse::data([
            'session' => new SessionResource($slot),
            'booking_id' => $booking?->id,
            'can_reserve' => $booking === null && TrainingPolicy::configured() !== null && (int) $slot->getAttribute('occupied') < $slot->capacity,
        ]);
    }

    public function book(Request $request, ScheduledSession $session, TrainingBookings $bookings): JsonResponse
    {
        $record = $bookings->reserve($request->user(), MobileMember::account($request), $session);

        return (new BookingResource($record->load(self::BOOKING_RELATIONS)))->response()->setStatusCode($record->wasRecentlyCreated ? 201 : 200);
    }

    public function bookings(PageRequest $request): AnonymousResourceCollection
    {
        return BookingResource::collection($this->ownedBookings($request)->latest('id')->paginate($request->size())
            ->appends($request->safe()->only(['per_page'])));
    }

    public function booking(Request $request, string $booking): BookingResource
    {
        $record = $this->ownedBookings($request)->findOrFail($booking);
        Gate::authorize('view', $record);

        return new BookingResource($record);
    }

    public function cancel(Request $request, string $booking, TrainingBookings $bookings): BookingResource
    {
        $record = $this->ownedBookings($request)->findOrFail($booking);
        $bookings->cancel($request->user(), $record);

        return new BookingResource($record->refresh());
    }

    public function attendance(PageRequest $request): AnonymousResourceCollection
    {
        return BookingResource::collection($this->ownedBookings($request)->whereHas('attendance')->latest('id')
            ->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function balances(PageRequest $request): AnonymousResourceCollection
    {
        return PrepaidBalanceResource::collection(MobileMember::account($request)->prepaidPackages()
            ->withCount(['bookings as held' => fn ($bookings) => $bookings->where('status', 'reserved')])
            ->latest('id')->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    /** @return Builder<ScheduledSession> */
    private function schedule(): Builder
    {
        return ScheduledSession::query()->availableToMembers(now())->with('service:id,name,kind');
    }

    /** @return Builder<SessionBooking> */
    private function ownedBookings(Request $request): Builder
    {
        return SessionBooking::query()->where('member_id', MobileMember::account($request)->id)->with(self::BOOKING_RELATIONS);
    }
}
