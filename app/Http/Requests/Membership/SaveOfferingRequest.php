<?php

namespace App\Http\Requests\Membership;

use App\Models\ServiceOffering;
use App\Services\CatalogMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveOfferingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $offering = $this->route('offering');

        return [
            'type' => ['required', Rule::in($offering instanceof ServiceOffering ? [$offering->type] : ['membership', 'day_pass'])],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', CatalogMoney::AMOUNT_RULE],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'duration_unit' => ['required', Rule::in(['hours', 'days', 'weeks', 'months'])],
            'benefits' => ['nullable', 'string', 'max:3000'],
            'entry_privileges' => ['required', 'string', 'max:3000'],
            'available_from' => ['nullable', 'date_format:Y-m-d'],
            'available_until' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('available_from'), 'after_or_equal:available_from')],
            'published' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function offeringAttributes(): array
    {
        return [...$this->safe()->except('price'), 'base_price_cents' => CatalogMoney::minorUnits((string) $this->validated('price'))];
    }
}
