<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Models\EntryAttempt;
use App\Models\GymVisit;
use App\Services\EntryPolicy;
use App\Services\GymEntry;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class CheckInController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/check-in/index', [
            ...$this->activity(),
            'policyReady' => EntryPolicy::configured() !== null,
        ]);
    }

    public function preview(CheckInRequest $request, GymEntry $entry): JsonResponse
    {
        return response()->json($entry->preview($request->user(), $request->validated('method'), $request->validated('identifier')));
    }

    public function store(CheckInRequest $request, GymEntry $entry): JsonResponse
    {
        $decision = $entry->checkIn(
            $request->user(),
            $request->validated('method'),
            $request->validated('identifier'),
            $request->validated('request_id'),
        );

        return response()->json([...$decision, ...$this->activity()]);
    }

    public function attempts(): Response
    {
        return Inertia::render('admin/check-in/attempts', [
            'attempts' => EntryAttempt::query()->with(['member.user:id,name', 'administrator:id,name'])->latest('id')->paginate(20),
        ]);
    }

    /** @return array<string, mixed> */
    private function activity(): array
    {
        $visits = GymVisit::query()->where('business_date', GymEntry::reportingDate(now()));

        return [
            'visitCount' => (clone $visits)->count(),
            'recent' => $visits->with(['member.user:id,name', 'administrator:id,name'])->latest('checked_in_at')->latest('id')->limit(8)->get(),
        ];
    }
}
