<?php

namespace App\Policies;

use App\Models\MatterAssignment;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tasks.view');
    }

    public function view(User $user, Task $task): bool
    {
        return $user->can('tasks.view') && $this->sameChamber($user, $task) && $this->matterAccess($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->can('tasks.create');
    }

    public function update(User $user, Task $task): bool
    {
        return $user->can('tasks.update') && $this->sameChamber($user, $task)
            && ($this->matterAccess($user, $task) || (int) $task->assigned_to === (int) $user->id);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can('tasks.delete') && $this->sameChamber($user, $task);
    }

    protected function sameChamber(User $user, Task $task): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($task->chamber_id);
    }

    protected function matterAccess(User $user, Task $task): bool
    {
        if ($user->is_platform_admin || $user->hasRole(['chamber_owner', 'clerk'])) {
            return true;
        }

        if ((int) $task->assigned_to === (int) $user->id || (int) $task->created_by === (int) $user->id) {
            return true;
        }

        if (! $task->matter_id) {
            return true;
        }

        return MatterAssignment::query()
            ->where('matter_id', $task->matter_id)
            ->where('user_id', $user->id)
            ->exists();
    }
}