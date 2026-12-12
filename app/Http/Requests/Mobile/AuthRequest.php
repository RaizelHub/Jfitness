<?php

namespace App\Http\Requests\Mobile;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AuthRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $email = ['required', 'string', 'email', 'max:255'];
        $confirmation = ['required', 'string', 'max:255'];
        $password = [...$this->passwordRules(), function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && strlen($value) > 72) {
                $fail('The password must use 72 bytes or fewer.');
            }
        }];

        return match (true) {
            $this->routeIs('api.v1.auth.register') => [
                'name' => $this->nameRules(),
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            $this->routeIs('api.v1.auth.login') => [
                'email' => $email,
                'password' => ['required', 'string', 'max:255'],
                'device_name' => ['required', 'string', 'max:100'],
                'two_factor_code' => ['nullable', 'string', 'regex:/\A[0-9]{6}\z/', 'prohibits:recovery_code'],
                'recovery_code' => ['nullable', 'string', 'max:100'],
            ],
            $this->routeIs('api.v1.auth.verify-email') => [
                'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            ],
            $this->routeIs('api.v1.auth.forgot-password') => ['email' => $email],
            $this->routeIs('api.v1.auth.reset-password') => [
                'email' => $email,
                'token' => ['required', 'string', 'max:255'],
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            default => [],
        };
    }
}
