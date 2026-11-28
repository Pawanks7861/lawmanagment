<?php

namespace App\Policies;

use App\Models\CourtOrder;
use App\Models\User;

class CourtOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('hearings.view');
    }

    public function view(User $user, CourtOrder $courtOrder): bool
    {
        return $user->can('hearings.view') && $this->sameChamber($user, $courtOrder);
    }

    public function create(User $user): bool
    {
        return $user->can('hearings.create');
    }

    public function update(User $user, CourtOrder $courtOrder): bool
    {
        return $user->can('hearings.update') && $this->sameChamber($user, $courtOrder);
    }

    public function delete(User $user, CourtOrder $courtOrder): bool
    {
        return $user->can('hearings.delete') && $this->sameChamber($user, $courtOrder);
    }

    protected function sameChamber(User $user, CourtOrder $courtOrder): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($courtOrder->chamber_id);
    }
}