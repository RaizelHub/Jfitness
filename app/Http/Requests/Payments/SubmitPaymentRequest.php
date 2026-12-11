<?php

namespace App\Http\Requests\Payments;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $purchase = $this->route('purchase');

        return $purchase instanceof PurchaseRequest && $this->user()->can('requestOffering', $purchase->member);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_.\/ -]{0,99}\z/'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:min_width=1,min_height=1,max_width=6000,max_height=6000'],
            'amount_cents' => ['prohibited'],
            'status' => ['prohibited'],
            'verified_by' => ['prohibited'],
        ];
    }
}
