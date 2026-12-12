<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\MemberPrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\SessionBooking;
use App\Models\TrainingService;
use App\Services\CatalogMoney;
use App\Services\TrainingBookings;
use App\Services\TrainingPolicy;
use App\Services\TrainingSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function calendar(Request $request): Response
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $start = CarbonImmutable::parse($data['date'] ?? now('Asia/Manila')->toDateString(), 'Asia/Manila')->startOfWeek();

        return Inertia::render('admin/training/calendar', [
            'week' => $start->toDateString(),
            'previous' => $start->subWeek()->toDateString(),
            'next' => $start->addWeek()->toDateString(),
            'sessions' => ScheduledSession::query()->with(['coach:id,name', 'service:id,name,kind'])
                ->withCount(['bookings as occupied' => fn ($query) => $query->where('status', '!=', 'cancelled')])
                ->where('starts_at', '>=', $start->utc())->where('starts_at', '<', $start->addWeek()->utc())
                ->orderBy('starts_at')->get(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(ScheduledSession $session, TrainingSchedule $schedule): Response
    {
        abort_unless($schedule->editable($session), 403);

        return $this->form($session);
    }

    public function store(Request $request, TrainingSchedule $schedule): RedirectResponse
    {
        return to_route('admin.training.sessions.show', $schedule->save(null, $this->sessionInput($request)));
    }

    public function update(Request $request, ScheduledSession $session, TrainingSchedule $schedule): RedirectResponse
    {
        return to_route('admin.training.sessions.show', $schedule->save($session, $this->sessionInput($request)));
    }

    public function availability(Request $request, ScheduledSession $session, TrainingSchedule $schedule): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', Rule::in(['open', 'close', 'cancel'])]]);
        $schedule->changeAvailability($session, $input['action']);

        return to_route('admin.training.sessions.show', $session);
    }

    public function show(ScheduledSession $session, TrainingSchedule $schedule): Response
    {
        $policy = TrainingPolicy::configured();
        $now = now();

        return Inertia::render('admin/training/attendance', [
            'session' => $session->load(['coach:id,name', 'service:id,name,kind']),
            'bookings' => $session->bookings()->with(['member.user:id,name', 'attendance.deduction'])->latest('id')->paginate(20),
            'editable' => $schedule->editable($session),
            'canChangeAvailability' => $session->cancelled_at === null && $session->starts_at->gt($now),
            'canCancelBooking' => $policy?->canCancel($now, $session->starts_at) ?? false,
            'canAttend' => $policy !== null && $session->cancelled_at === null && $now->gte($session->starts_at),
            'canMiss' => $policy?->recordMissed === true && $session->cancelled_at === null && $now->gte($session->ends_at),
        ]);
    }

    public function bookings(Request $request): Response
    {
        $input = $request->validate(['status' => ['nullable', Rule::in(['reserved', 'attended', 'cancelled', 'missed'])]]);
        $status = $input['status'] ?? '';

        return Inertia::render('admin/training/bookings', [
            'bookings' => SessionBooking::query()->with(['member.user:id,name', 'session:id,title,starts_at'])
                ->when($status !== '', fn ($query) => $query->where('status', $status))->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function cancel(Request $request, SessionBooking $booking, TrainingBookings $bookings): RedirectResponse
    {
        $bookings->cancel($request->user(), $booking);

        return to_route('admin.training.sessions.show', $booking->scheduled_session_id);
    }

    public function attendance(Request $request, SessionBooking $booking, TrainingBookings $bookings): RedirectResponse
    {
        $outcome = $request->validate(['outcome' => ['required', Rule::in(['attended', 'missed'])]]);
        $bookings->recordAttendance($request->user(), $booking, $outcome['outcome']);

        return to_route('admin.training.sessions.show', $booking->scheduled_session_id);
    }

    public function balances(): Response
    {
        return Inertia::render('admin/training/balances', [
            'balances' => MemberPrepaidPackage::query()->with('member.user:id,name')
                ->withCount(['bookings as held' => fn ($query) => $query->where('status', 'reserved')])
                ->latest('id')->paginate(20),
        ]);
    }

    public function balance(MemberPrepaidPackage $balance): Response
    {
        return Inertia::render('admin/training/balance', [
            'balance' => $balance->load('member.user:id,name')
                ->loadCount(['bookings as held' => fn ($query) => $query->where('status', 'reserved')]),
            'deductions' => $balance->deductions()->with('attendance:id,session_booking_id,recorded_by')->latest('id')->paginate(20),
        ]);
    }

    private function form(?ScheduledSession $session): Response
    {
        return Inertia::render('admin/training/session-form', [
            'session' => $session === null ? null : [...$session->toArray(),
                'local_start' => $session->starts_at->setTimezone('Asia/Manila')->format('Y-m-d\TH:i'),
                'duration' => (int) $session->starts_at->diffInMinutes($session->ends_at),
            ],
            'coaches' => CoachProfile::query()->where('active', true)->with('services:id,name')->orderBy('name')->get(['id', 'name']),
            'services' => TrainingService::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'kind']),
        ]);
    }

    /** @return array<string, mixed> */
    private function sessionInput(Request $request): array
    {
        return $request->validate([
            'coach_profile_id' => ['required', 'integer', 'exists:coach_profiles,id'],
            'training_service_id' => ['required', 'integer', 'exists:training_services,id'],
            'title' => ['required', 'string', 'max:120'],
            'local_start' => ['required', 'date_format:Y-m-d\TH:i'],
            'duration' => ['required', 'integer', 'between:1,1440'],
            'capacity' => ['required', 'integer', 'between:1,1000'],
            'fee' => ['required', CatalogMoney::AMOUNT_RULE],
            'venue' => ['required', 'string', 'max:160'],
            'equipment' => ['nullable', 'string', 'max:1500'],
            'open' => ['required', 'boolean'],
        ]);
    }
}
