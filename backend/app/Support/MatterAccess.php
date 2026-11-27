<?php

namespace App\Support;

use App\Models\Matter;
use App\Models\MatterAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MatterAccess
{
    public static function hasBroadMatterView(User $user): bool
    {
        return $user->is_platform_admin
            || $user->hasRole(['chamber_owner', 'advocate', 'clerk']);
    }

    public static function canViewMatter(User $user, Matter $matter): bool
    {
        if ($user->is_platform_admin || self::hasBroadMatterView($user)) {
            return true;
        }

        if ($matter->confidentiality === 'standard') {
            return true;
        }

        if ((int) $matter->assigned_advocate_id === (int) $user->id) {
            return true;
        }

        return MatterAssignment::query()
            ->where('matter_id', $matter->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * @param  Builder<Matter>  $query
     */
    public static function applyViewableMattersScope(Builder $query, User $user): Builder
    {
        if (self::hasBroadMatterView($user)) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($user): void {
            $inner->where('confidentiality', 'standard')
                ->orWhere('assigned_advocate_id', $user->id)
                ->orWhereHas('assignments', function (Builder $assignments) use ($user): void {
                    $assignments->where('user_id', $user->id);
                });
        });
    }

    public static function canAccessMatterScoped(User $user, ?int $matterId, ?int $assignedAdvocateId = null): bool
    {
        if (! $matterId) {
            return true;
        }

        if (self::hasBroadMatterView($user)) {
            return true;
        }

        if ($assignedAdvocateId && (int) $assignedAdvocateId === (int) $user->id) {
            return true;
        }

        $matter = Matter::query()->find($matterId);

        return $matter ? self::canViewMatter($user, $matter) : false;
    }
}