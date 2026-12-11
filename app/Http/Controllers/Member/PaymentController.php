<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\SubmitPaymentRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PurchaseRequest;
use App\Services\RecordPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $member = $request->user()->member()->firstOrFail();

        return Inertia::render('member/payments/index', [
            'payments' => Payment::query()->whereHas('purchase', fn ($purchases) => $purchases->where('member_id', $member->id))
                ->with(['purchase:id,member_id,snapshot', 'receipt:id,payment_id,number'])->latest('id')->paginate(15),
            'pendingPurchases' => $member->purchaseRequests()->where('status', 'pending_payment')
                ->whereDoesntHave('payments', fn ($payments) => $payments->where('status', 'pending'))
                ->select('id', 'total_cents', 'snapshot')->latest('id')->paginate(10, pageName: 'request_page'),
        ]);
    }

    public function show(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        return Inertia::render('member/payments/show', [
            'payment' => $payment->load(['purchase:id,member_id,snapshot,status', 'receipt:id,payment_id,number']),
            'hasEvidence' => $payment->evidence_path !== null,
        ]);
    }

    public function create(PurchaseRequest $purchase): Response
    {
        Gate::authorize('requestOffering', $purchase->member);

        return Inertia::render('member/payments/create', [
            'purchase' => $purchase->only(['id', 'status', 'total_cents', 'snapshot']),
            'underReview' => $purchase->payments()->where('status', 'pending')->exists(),
            'methods' => PaymentMethod::query()->where('active', true)->orderBy('name')
                ->get(['id', 'channel', 'name', 'instructions', 'requires_reference', 'requires_evidence']),
        ]);
    }

    public function store(SubmitPaymentRequest $request, PurchaseRequest $purchase, RecordPayment $payments): RedirectResponse
    {
        $payment = $payments->submit(
            $purchase,
            PaymentMethod::query()->findOrFail((int) $request->validated('payment_method_id')),
            $request->user(),
            $request->validated('reference'),
            $request->file('evidence'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment submitted for staff review.']);

        return to_route('member.payments.show', $payment);
    }
}
