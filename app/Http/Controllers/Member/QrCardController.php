<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\GymEntry;
use App\Services\MemberQrCards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QrCardController extends Controller
{
    public function show(Request $request, MemberQrCards $cards): Response
    {
        $user = $request->user();
        $member = $user->member()->firstOrFail();

        return Inertia::render('member/qr-card', [
            'member' => ['name' => $user->name, 'number' => $member->number],
            'payload' => $cards->card($member, $user)?->payload,
            'membership' => GymEntry::displayMembership($member, now()),
        ]);
    }

    public function replace(Request $request, MemberQrCards $cards): RedirectResponse
    {
        $user = $request->user();
        $cards->replace($user->member()->firstOrFail(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'A new membership QR is ready.']);

        return to_route('member.qr-card.show');
    }

    public function revoke(Request $request, MemberQrCards $cards): RedirectResponse
    {
        $user = $request->user();
        $cards->revoke($user->member()->firstOrFail(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Membership QR revoked.']);

        return to_route('member.qr-card.show');
    }
}
