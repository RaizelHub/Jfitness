<?php

namespace App\Http\Requests\Membership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->user()->member;

        return $member !== null && $this->user()->can('requestOffering', $member);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'price_option' => ['required', 'string', 'regex:/\A(?:base|(?:rate|promotion):[1-9][0-9]{0,19})\z/'],
            'expected_price_cents' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'purpose' => ['required', Rule::in(['purchase', 'renewal'])],
            'price' => ['prohibited'],
            'total_cents' => ['prohibited'],
            'status' => ['prohibited'],
            'member_id' => ['prohibited'],
            'starts_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
        ];
    }
}
