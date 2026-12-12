<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ContactVerification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendMobileVerification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 20;

    public function __construct(public readonly int $userId) {}

    public function handle(ContactVerification $verification): void
    {
        $user = User::query()->where('role', UserRole::Member)->whereNull('email_verified_at')
            ->whereHas('member', fn ($members) => $members->whereNull('archived_at'))->find($this->userId);

        if ($user !== null) {
            $verification->send($user);
        }
    }
}
