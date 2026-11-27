<?php

namespace App\Policies;

use App\Models\Matter;
use App\Models\User;

class MatterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('matters.view');
    }

    public function view(User $user, Matter $matter): bool
    {
        return $user->can('matters.view') && $this->sameChamber($user, $matter);
    }

    public function create(User $user): bool
    {
        return $user->can('matters.create');
    }

    public function update(User $user, Matter $matter): bool
    {
        return $user->can('matters.update') && $this->sameChamber($user, $matter);
    }

    public function delete(User $user, Matter $matter): bool
    {
        return $user->can('matters.delete') && $this->sameChamber($user, $matter);
    }

    protected function sameChamber(User $user, Matter $matter): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($matter->chamber_id);
    }
}