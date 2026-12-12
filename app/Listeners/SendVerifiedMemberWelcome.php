<?php

namespace App\Listeners;

use App\Enums\EmailTemplate;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\TransactionalEmails;
use Illuminate\Auth\Events\Verified;

class SendVerifiedMemberWelcome
{
    public function __construct(private readonly TransactionalEmails $emails) {}

    public function handle(Verified $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || $user->role !== UserRole::Member || ! $user->hasVerifiedEmail()) {
            return;
        }
        $this->emails->enqueue(EmailTemplate::Welcome, $user);
    }
}
