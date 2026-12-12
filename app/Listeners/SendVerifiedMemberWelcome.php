<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ResendTemplateMail;
use Illuminate\Auth\Events\Verified;

class SendVerifiedMemberWelcome
{
    public function __construct(private readonly ResendTemplateMail $mail) {}

    public function handle(Verified $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || $user->role !== UserRole::Member || ! $user->hasVerifiedEmail()
            || ! ResendTemplateMail::usesResend(config('mail.default'))) {
            return;
        }

        $member = $user->member()->first();
        if ($member === null) {
            return;
        }

        $key = hash_hmac('sha256', 'member-welcome|'.$user->id, config('app.key'));
        $this->mail->welcome($user->email, $user->name, $member->number, $key);
    }
}
