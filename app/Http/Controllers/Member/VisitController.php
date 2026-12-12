<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function index(Request $request): Response
    {
        $member = $request->user()->member()->firstOrFail();

        return Inertia::render('member/visits', [
            'visits' => $member->gymVisits()->latest('checked_in_at')->latest('id')
                ->paginate(15, ['id', 'checked_in_at', 'business_date']),
        ]);
    }
}
