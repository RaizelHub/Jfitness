<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, Member $member): bool
    {
        return $user->role === UserRole::Admin || $user->id === $member->user_id;
    }

    public function update(User $user, Member $member): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function requestOffering(User $user, Member $member): bool
    {
        return $user->role === UserRole::Member && $user->id === $member->user_id && $member->archived_at === null;
    }

    public function manageQr(User $user, Member $member): bool
    {
        return $user->role === UserRole::Admin || $this->requestOffering($user, $member);
    }
}
