<?php

namespace App\Policies;

use App\Models\PhysicalFile;
use App\Models\User;

class PhysicalFilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view');
    }

    public function view(User $user, PhysicalFile $physicalFile): bool
    {
        return $user->can('documents.view') && $this->sameChamber($user, $physicalFile);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.create');
    }

    public function update(User $user, PhysicalFile $physicalFile): bool
    {
        return $user->can('documents.update') && $this->sameChamber($user, $physicalFile);
    }

    protected function sameChamber(User $user, PhysicalFile $physicalFile): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($physicalFile->chamber_id);
    }
}