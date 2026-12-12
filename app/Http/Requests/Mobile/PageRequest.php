<?php

namespace App\Http\Requests\Mobile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            ...($this->routeIs('api.v1.training.sessions') ? ['kind' => ['sometimes', Rule::in(['group', 'personal'])]] : []),
        ];
    }

    public function size(): int
    {
        return (int) $this->validated('per_page', 15);
    }
}
