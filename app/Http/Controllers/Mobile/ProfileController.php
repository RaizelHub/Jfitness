<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Resources\Mobile\ProfileResource;
use App\Http\Responses\MobileResponse;
use App\Models\GymVisit;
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

        return MobileResponse::data([
            'profile' => new ProfileResource($member),
            'membership_status' => MembershipStatus::for($member),
            'visit_count' => $member->gymVisits()->count(),
            'recent_visits' => $member->gymVisits()->latest('checked_in_at')->latest('id')->limit(3)->get()
                ->map(fn (GymVisit $visit) => $visit->only(['checked_in_at', 'business_date'])),
        ]);
    }
}
