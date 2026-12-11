<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function accessAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function accessMember(User $user): bool
    {
        return $user->role === UserRole::Member;
    }

    public function update(User $user, User $profile): bool
    {
        return $user->is($profile);
    }
}
