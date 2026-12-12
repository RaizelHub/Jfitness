<?php

namespace App\Http\Responses;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;

class PasswordRecoveryFailed implements FailedPasswordResetResponse
{
    public function toResponse($request): never
    {
        throw ValidationException::withMessages(['email' => __('passwords.token')]);
    }
}
