<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Member = 'member';

    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}
