<?php

namespace App\Services;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\UserRole;
use App\Http\Middleware\MobileMember;
use App\Jobs\SendMobileVerification;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use SensitiveParameter;

class MobileAuthentication
{
    public function __construct(
        private readonly CreateNewUser $registration,
        private readonly ResetUserPassword $passwords,
        private readonly TwoFactorAuthenticationProvider $twoFactor,
    ) {}

    /** @param array<string, string> $input */
    public function register(#[SensitiveParameter] array $input): void
    {
        try {
            $user = $this->registration->create($input);
        } catch (UniqueConstraintViolationException $exception) {
            if (! User::query()->where('email', $input['email'])->exists()) {
                throw $exception;
            }

            return;
        } catch (ValidationException $exception) {
            if (array_keys($exception->errors()) !== ['email'] || ! User::query()->where('email', $input['email'])->exists()) {
                throw $exception;
            }

            return;
        }

        SendMobileVerification::dispatch($user->id)->onConnection('database')->onQueue('email-auth')->afterCommit();
    }

    /**
     * @param  array<string, string|null>  $input
     * @return array{token: string, token_type: string, expires_at: string, verification_required: bool}|'invalid_credentials'|'two_factor_required'
     */
    public function login(#[SensitiveParameter] array $input): array|string
    {
        return (new Timebox)->call(fn () => DB::transaction(function () use ($input): array|string {
            $user = User::query()->where('email', $input['email'])->lockForUpdate()->first();
            $password = (string) $input['password'];
            if ($user === null || strlen($password) > 72 || ! Hash::check($password, $user->password)
                || $user->role !== UserRole::Member || ! $user->member()->whereNull('archived_at')->exists()) {
                return 'invalid_credentials';
            }

            if ($user->two_factor_secret !== null && (! Fortify::confirmsTwoFactorAuthentication() || $user->two_factor_confirmed_at !== null)
                && ! $this->verifySecondFactor($user, $input)) {
                return 'two_factor_required';
            }

            $verified = $user->hasVerifiedEmail();
            $expires = $verified ? now()->addDays(30) : now()->addMinutes(ContactVerification::EXPIRY_MINUTES);
            $token = $user->createToken((string) $input['device_name'], [$verified ? MobileMember::ACCESS : MobileMember::VERIFY], $expires);

            return [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expires->toISOString(),
                'verification_required' => ! $verified,
            ];
        }, attempts: 3), 250_000);
    }

    public function requestPasswordReset(string $email): void
    {
        Password::sendResetLink($this->resetCredentials($email));
    }

    /** @param array<string, string> $input */
    public function resetPassword(#[SensitiveParameter] array $input): bool
    {
        return DB::transaction(fn () => Password::reset([
            ...$input,
            ...$this->resetCredentials($input['email'], lock: true),
        ], function (User $user) use ($input): void {
            $user->setRememberToken(Str::random(60));
            $this->passwords->reset($user, $input);
            $user->tokens()->delete();
            DB::afterCommit(fn () => event(new PasswordReset($user)));
        }) === Password::PasswordReset, attempts: 3);
    }

    /** @return array<int|string, mixed> */
    private function resetCredentials(string $email, bool $lock = false): array
    {
        return [
            'email' => $email,
            'role' => UserRole::Member->value,
            fn (Builder $users) => $users->whereHas('member', fn ($members) => $members->whereNull('archived_at'))
                ->when($lock, fn (Builder $accounts) => $accounts->lockForUpdate()),
        ];
    }

    /** @param array<string, string|null> $input */
    private function verifySecondFactor(User $user, #[SensitiveParameter] array $input): bool
    {
        $recovery = $input['recovery_code'] ?? null;
        if ($recovery !== null) {
            foreach ($user->recoveryCodes() as $code) {
                if (hash_equals($code, $recovery)) {
                    $user->replaceRecoveryCode($code);

                    return true;
                }
            }

            return false;
        }

        return $user->two_factor_secret !== null && isset($input['two_factor_code'])
            && $this->twoFactor->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $input['two_factor_code']);
    }
}
