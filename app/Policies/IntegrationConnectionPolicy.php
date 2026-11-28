<?php

namespace App\Policies;

use App\Models\IntegrationConnection;
use App\Models\User;

class IntegrationConnectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('integrations.view') || $user->can('settings.manage');
    }

    public function view(User $user, IntegrationConnection $connection): bool
    {
        return $this->viewAny($user)
            && (int) $connection->chamber_id === (int) $user->current_chamber_id;
    }

    public function manage(User $user, ?IntegrationConnection $connection = null): bool
    {
        if (! $user->can('integrations.manage') && ! $user->can('settings.manage')) {
            return false;
        }

        if ($connection) {
            return (int) $connection->chamber_id === (int) $user->current_chamber_id;
        }

        return true;
    }
}
