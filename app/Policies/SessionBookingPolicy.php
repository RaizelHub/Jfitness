<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SessionBooking;
use App\Models\User;

class SessionBookingPolicy
{
    public function view(User $user, SessionBooking $booking): bool
    {
        return match ($user->role) {
            UserRole::Admin => true,
            UserRole::Member => $booking->member->user_id === $user->id,
        };
    }
}
