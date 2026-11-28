<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChamberFinanceAccess
{
    protected function sameChamber(User $user, object $model): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($model->chamber_id);
    }

    protected function isChamberOwner(User $user): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        $chamberId = app()->bound('current_chamber_id') ? app('current_chamber_id') : $user->current_chamber_id;

        if (! $chamberId) {
            return false;
        }

        return $user->chamberMemberships()
            ->where('chamber_id', $chamberId)
            ->where('is_owner', true)
            ->where('status', 'active')
            ->exists();
    }

    protected function canManageInvoices(User $user): bool
    {
        return $user->can('invoices.create') || $user->can('invoices.update') || $this->isChamberOwner($user);
    }
}