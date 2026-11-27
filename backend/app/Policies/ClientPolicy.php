<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('clients.view');
    }

    public function view(User $user, Client $client): bool
    {
        return $user->can('clients.view') && $this->sameChamber($user, $client);
    }

    public function create(User $user): bool
    {
        return $user->can('clients.create');
    }

    public function update(User $user, Client $client): bool
    {
        return $user->can('clients.update') && $this->sameChamber($user, $client);
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->can('clients.delete') && $this->sameChamber($user, $client);
    }

    protected function sameChamber(User $user, Client $client): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($client->chamber_id);
    }
}