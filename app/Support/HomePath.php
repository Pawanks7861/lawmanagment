<?php

namespace App\Support;

use App\Models\User;

/**
 * Chamber-first landing for Inertia (Option B single URL).
 * Chamber-first home path for dual-hat and single-role users.
 */
final class HomePath
{
    /** @var list<string> */
    private const CHAMBER_ROLES = [
        'chamber_owner',
        'advocate',
        'junior_advocate',
        'clerk',
        'accounts',
    ];

    public static function for(?User $user): string
    {
        if (! $user) {
            return route('login');
        }

        if ($user->hasRole('client')) {
            return route('portal.dashboard');
        }

        if (self::hasChamberWorkspace($user)) {
            return route('dashboard');
        }

        if ($user->is_platform_admin) {
            return route('platform.dashboard');
        }

        return route('dashboard');
    }

    public static function hasChamberWorkspace(User $user): bool
    {
        if ($user->current_chamber_id !== null) {
            return true;
        }

        if ($user->hasAnyRole(self::CHAMBER_ROLES)) {
            return true;
        }

        return $user->chamberMemberships()
            ->where('status', 'active')
            ->exists();
    }
}
