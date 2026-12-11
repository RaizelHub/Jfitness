<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        $member = $payment->purchase->member;

        return $member->user_id === $user->id && $member->archived_at === null;
    }

    public function review(User $user, Payment $payment): bool
    {
        return $user->role === UserRole::Admin;
    }
}
