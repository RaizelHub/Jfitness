<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Requests\Mobile\PageRequest;
use App\Http\Requests\Payments\SubmitPaymentRequest;
use App\Http\Resources\Mobile\PaymentResource;
use App\Http\Resources\Mobile\ReceiptResource;
use App\Http\Responses\MobileResponse;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PurchaseRequest;
use App\Models\Receipt;
use App\Services\RecordPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function methods(): JsonResponse
    {
        return MobileResponse::data([
            'methods' => PaymentMethod::query()->where('active', true)->where('channel', '!=', 'cash')->orderBy('name')->orderBy('id')
                ->get(['id', 'channel', 'name', 'instructions', 'requires_reference', 'requires_evidence']),
        ]);
    }

    public function payments(PageRequest $request): AnonymousResourceCollection
    {
        return PaymentResource::collection($this->paymentQuery($request)->latest('id')
            ->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function payment(Request $request, string $payment): PaymentResource
    {
        $record = $this->paymentQuery($request)->findOrFail($payment);
        Gate::authorize('view', $record);

        return new PaymentResource($record);
    }

    public function submit(SubmitPaymentRequest $request, PurchaseRequest $purchase, RecordPayment $payments): JsonResponse
    {
        $payment = $payments->submit(
            $purchase,
            PaymentMethod::query()->findOrFail((int) $request->validated('payment_method_id')),
            $request->user(),
            $request->validated('reference'),
            $request->file('evidence'),
        );

        return (new PaymentResource($payment->load(['purchase', 'receipt'])))->response()->setStatusCode(201);
    }

    public function receipts(PageRequest $request): AnonymousResourceCollection
    {
        return ReceiptResource::collection($this->receiptQuery($request)->latest('confirmed_at')->latest('id')
            ->paginate($request->size())->appends($request->safe()->only(['per_page'])));
    }

    public function receipt(Request $request, string $receipt): ReceiptResource
    {
        $record = $this->receiptQuery($request)->with('payment.purchase.member')->findOrFail($receipt);
        Gate::authorize('view', $record->payment);

        return new ReceiptResource($record);
    }

    /** @return Builder<Payment> */
    private function paymentQuery(Request $request): Builder
    {
        $member = MobileMember::account($request);

        return Payment::query()->whereHas('purchase', fn ($purchases) => $purchases->where('member_id', $member->id))
            ->with(['purchase', 'receipt:id,payment_id']);
    }

    /** @return Builder<Receipt> */
    private function receiptQuery(Request $request): Builder
    {
        $member = MobileMember::account($request);

        return Receipt::query()->whereHas('payment.purchase', fn ($purchases) => $purchases->where('member_id', $member->id));
    }
}
