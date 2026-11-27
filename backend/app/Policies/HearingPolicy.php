<?php

namespace App\Policies;

use App\Models\Hearing;
use App\Models\MatterAssignment;
use App\Models\User;

class HearingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('hearings.view');
    }

    public function view(User $user, Hearing $hearing): bool
    {
        return $user->can('hearings.view') && $this->sameChamber($user, $hearing) && $this->matterAccess($user, $hearing);
    }

    public function create(User $user): bool
    {
        return $user->can('hearings.create');
    }

    public function update(User $user, Hearing $hearing): bool
    {
        return $user->can('hearings.update') && $this->sameChamber($user, $hearing) && $this->matterAccess($user, $hearing);
    }

    public function delete(User $user, Hearing $hearing): bool
    {
        return $user->can('hearings.delete') && $this->sameChamber($user, $hearing);
    }

    public function complete(User $user, Hearing $hearing): bool
    {
        return $this->update($user, $hearing);
    }

    protected function sameChamber(User $user, Hearing $hearing): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($hearing->chamber_id);
    }

    protected function matterAccess(User $user, Hearing $hearing): bool
    {
        if ($user->is_platform_admin || $user->hasRole(['chamber_owner', 'clerk'])) {
            return true;
        }

        if (! $hearing->matter_id) {
            return true;
        }

        if ((int) $hearing->assigned_advocate_id === (int) $user->id
            || (int) $hearing->supporting_advocate_id === (int) $user->id) {
            return true;
        }

        return MatterAssignment::query()
            ->where('matter_id', $hearing->matter_id)
            ->where('user_id', $user->id)
            ->exists();
    }
}