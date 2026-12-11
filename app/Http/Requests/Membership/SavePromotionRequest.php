<?php

namespace App\Http\Requests\Membership;

use App\Services\CatalogMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'discount_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'amount' => ['required', CatalogMoney::AMOUNT_RULE],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'active' => ['required', 'boolean'],
            'rate_category_id' => ['nullable', 'integer', 'exists:rate_categories,id'],
            'offering_ids' => ['required', 'array', 'min:1'],
            'offering_ids.*' => ['required', 'integer', 'distinct', 'exists:service_offerings,id'],
        ];
    }
}
