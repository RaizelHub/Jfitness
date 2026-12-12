<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PurchaseRequest;
use App\Models\ServiceOffering;
use App\Services\ConfirmPayment;
use App\Services\FulfillmentPolicy;
use App\Services\RecordPayment;
use App\Services\TrainingPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...Payment::STATES, 'all'])],
            'method' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $payments = Payment::query()->with(['purchase.member.user:id,name', 'receipt:id,payment_id,number'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('payment_method_id', $method));

        if (! empty($filters['search'])) {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['search'])).'%';
            $payments->where(fn ($query) => $query->whereRaw("LOWER(reference) LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('purchase.member', fn ($members) => $members->whereRaw("LOWER(number) LIKE ? ESCAPE '!'", [$search])
                    ->orWhereHas('user', fn ($users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$search]))));
        }

        return Inertia::render('admin/payments/index', [
            'payments' => $payments->latest('id')->paginate(15)->withQueryString(),
            'filters' => [...$filters, 'status' => $status],
            'methods' => PaymentMethod::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        return Inertia::render('admin/payments/show', [
            'payment' => $payment->load(['purchase.member.user:id,name', 'verifier:id,name', 'receipt:id,payment_id,number']),
            'hasEvidence' => $payment->evidence_path !== null,
            'canConfirm' => FulfillmentPolicy::configured() !== null
                && (($payment->purchase->snapshot['offering']['type'] ?? null) !== ServiceOffering::TRAINING_PACKAGE || TrainingPolicy::configured() !== null),
            'history' => DB::table('payment_status_history')->join('users', 'users.id', '=', 'payment_status_history.actor_id')
                ->where('payment_id', $payment->id)->orderBy('payment_status_history.id')
                ->get(['payment_status_history.status', 'payment_status_history.reason', 'payment_status_history.created_at', 'users.name as actor']),
        ]);
    }

    public function confirm(Request $request, Payment $payment, ConfirmPayment $settlement): RedirectResponse
    {
        Gate::authorize('review', $payment);
        $request->validate(['funds_verified' => ['accepted'], 'amount_cents' => ['prohibited']]);
        $receipt = $settlement->confirm($payment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment confirmed. Receipt available.']);

        return to_route('admin.receipts.show', $receipt);
    }

    public function reject(Request $request, Payment $payment, ConfirmPayment $settlement): RedirectResponse
    {
        Gate::authorize('review', $payment);
        $input = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $settlement->reject($payment, $request->user(), $input['reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment rejected.']);

        return to_route('admin.payments.show', $payment);
    }

    public function cash(Request $request): Response
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $purchases = PurchaseRequest::query()->where('status', 'pending_payment')
            ->whereDoesntHave('payments', fn ($payments) => $payments->where('status', 'pending'))
            ->whereHas('member', fn ($members) => $members->whereNull('archived_at'))
            ->with('member.user:id,name');

        if (! empty($data['search'])) {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($data['search'])).'%';
            $purchases->whereHas('member', fn ($members) => $members->whereRaw("LOWER(number) LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('user', fn ($users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$search])));
        }

        return Inertia::render('admin/payments/cash', [
            'purchases' => $purchases->latest('id')->paginate(15)->withQueryString(),
            'search' => $data['search'] ?? '',
            'cashAvailable' => $this->cashMethod() !== null,
        ]);
    }

    public function createCash(PurchaseRequest $purchase): Response
    {
        return Inertia::render('admin/payments/record-cash', [
            'purchase' => $purchase->load('member.user:id,name'),
            'cashAvailable' => $this->cashMethod() !== null && $purchase->status === 'pending_payment'
                && $purchase->member->archived_at === null && ! $purchase->payments()->where('status', 'pending')->exists(),
        ]);
    }

    public function storeCash(Request $request, PurchaseRequest $purchase, RecordPayment $payments): RedirectResponse
    {
        $request->validate(['cash_received' => ['accepted'], 'amount_cents' => ['prohibited']]);
        $method = $this->cashMethod();

        if ($method === null) {
            throw ValidationException::withMessages(['cash_received' => 'Cash payments are currently unavailable.']);
        }

        $payment = $payments->submit($purchase, $method, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cash recorded for verification.']);

        return to_route('admin.payments.show', $payment);
    }

    private function cashMethod(): ?PaymentMethod
    {
        return PaymentMethod::query()->where('channel', 'cash')->where('active', true)->first();
    }
}
