<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserInvitation;

class UserInvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['chamber_owner', 'clerk']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['chamber_owner', 'clerk']);
    }
}