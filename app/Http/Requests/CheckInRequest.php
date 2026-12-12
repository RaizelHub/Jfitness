<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /** @return array<string, array<string>> */
    public function rules(): array
    {
        return [
            'method' => ['required', 'in:qr,member_number'],
            'identifier' => ['required', 'string', 'max:256'],
            'request_id' => $this->routeIs('admin.check-in.store') ? ['required', 'uuid'] : ['prohibited'],
        ];
    }
}
