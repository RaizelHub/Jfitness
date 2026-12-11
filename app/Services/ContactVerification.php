<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ContactVerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactVerification
{
    private const EXPIRY_MINUTES = 10;

    private const RESEND_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function send(User $account): bool
    {
        $mailer = config('contact.verification_mailer') ?: config('mail.default');

        if (app()->isProduction() && in_array(config('mail.mailers.'.$mailer.'.transport'), ['log', 'array'], true)) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $email = DB::transaction(function () use ($account, $code): ?string {
            $user = User::query()->lockForUpdate()->findOrFail($account->id);
            $current = DB::table('contact_verifications')->where('user_id', $user->id)->first();

            if ($user->hasVerifiedEmail() || ($current && now()->lt(Date::parse($current->sent_at)->addSeconds(self::RESEND_SECONDS)))) {
                return null;
            }

            $now = now();

            DB::table('contact_verifications')->updateOrInsert(['user_id' => $user->id], [
                'code_hash' => $this->digest($user, $code),
                'attempts' => 0,
                'sent_at' => $now,
                'expires_at' => $now->copy()->addMinutes(self::EXPIRY_MINUTES),
            ]);

            return $user->email;
        });

        if ($email === null) {
            return false;
        }

        try {
            Notification::route('mail', $email)->notify(new ContactVerificationCode($code, self::EXPIRY_MINUTES));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function verify(User $account, string $code): bool
    {
        $verified = DB::transaction(function () use ($account, $code): ?User {
            $user = User::query()->lockForUpdate()->findOrFail($account->id);
            $challenge = DB::table('contact_verifications')->where('user_id', $user->id);
            $current = $challenge->first();

            if ($user->hasVerifiedEmail()) {
                return $user;
            }

            if ($current === null || $current->attempts >= self::MAX_ATTEMPTS || now()->gte(Date::parse($current->expires_at))) {
                return null;
            }

            if (! hash_equals($current->code_hash, $this->digest($user, $code))) {
                $challenge->increment('attempts');

                return null;
            }

            if (! $user->markEmailAsVerified()) {
                return null;
            }

            $challenge->delete();

            return $user;
        });

        if ($verified === null) {
            return false;
        }

        $account->refresh();

        if ($verified->wasChanged('email_verified_at')) {
            event(new Verified($verified));
        }

        return true;
    }

    private function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', 'contact-verification|'.$user->id.'|'.$user->email.'|'.$code, config('app.key'));
    }
}
