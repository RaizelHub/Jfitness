<?php

namespace App\Http\Controllers\Payments;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $query = Receipt::query();

        if ($user->role === UserRole::Member) {
            $member = $user->member()->firstOrFail();
            $query->whereHas('payment.purchase', fn ($purchases) => $purchases->where('member_id', $member->id));
        }

        return Inertia::render($user->role->value.'/payments/receipts', [
            'receipts' => $query->latest('confirmed_at')->latest('id')->paginate(15)->through(fn (Receipt $receipt) => $receipt->displayData()),
        ]);
    }

    public function show(Request $request, Receipt $receipt): Response
    {
        Gate::authorize('view', $receipt->payment);

        return Inertia::render($request->user()->role->value.'/payments/receipt', ['receipt' => $receipt->displayData()]);
    }
}
