<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\ContactVerification;
use App\Services\ResendTemplateMail;
use App\Services\TransactionalEmails;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use SensitiveParameter;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member|null $member
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $attributes = ['role' => UserRole::Member->value];

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->role === UserRole::Member) {
                Member::provision($user);
            }
        });

        static::updated(function (User $user): void {
            if ($user->wasChanged(['password', 'email', 'role', 'two_factor_secret', 'two_factor_confirmed_at'])) {
                $user->tokens()->delete();
            }
        });
    }

    /** @return HasOne<Member, $this> */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        app(ContactVerification::class)->send($this);
    }

    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        if (ResendTemplateMail::usesResend(config('mail.default'))) {
            app(TransactionalEmails::class)->reset($this, $token);
        } elseif (app()->environment(['local', 'testing']) && config('mail.default') === 'array') {
            parent::sendPasswordResetNotification($token);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => UserRole::class,
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
