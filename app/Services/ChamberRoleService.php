<?php

namespace App\Services;

use App\Models\ChamberMember;
use App\Models\User;
use App\Support\ChamberRoles;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ChamberRoleService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRoles(int $chamberId): array
    {
        $system = Role::query()
            ->whereIn('name', ChamberRoles::ASSIGNABLE_SYSTEM_ROLES)
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $custom = Role::query()
            ->where('name', 'like', ChamberRoles::customPrefix($chamberId).'%')
            ->orderBy('name')
            ->get();

        return $system->merge($custom)->map(fn (Role $role) => $this->rolePayload($role, $chamberId))->values()->all();
    }

    public function createCustomRole(int $chamberId, string $slug, ?string $label = null): Role
    {
        $name = ChamberRoles::customRoleName($chamberId, $slug);

        return Role::findOrCreate($name, 'web');
    }

    public function updateCustomRole(Role $role, int $chamberId, string $slug): Role
    {
        abort_unless(ChamberRoles::isCustomRoleName($role->name, $chamberId), 422, 'Only custom chamber roles can be updated.');

        $newName = ChamberRoles::customRoleName($chamberId, $slug);
        $role->name = $newName;
        $role->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    public function deleteCustomRole(Role $role, int $chamberId): void
    {
        abort_unless(ChamberRoles::roleIsDeletable($role, $chamberId), 403, 'This role cannot be deleted.');

        DB::transaction(function () use ($role): void {
            $role->permissions()->detach();
            $role->users()->detach();
            $role->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function syncRolePermissions(Role $role, int $chamberId, array $permissionNames): Role
    {
        if (ChamberRoles::isCustomRoleName($role->name, $chamberId)) {
            // custom role
        } elseif (in_array($role->name, ChamberRoles::ASSIGNABLE_SYSTEM_ROLES, true)) {
            // system role in chamber context — only chamber_owner may get full sync? restrict to custom only
            abort_if($role->name === 'chamber_owner' || $role->name === 'platform_super_admin', 403);
        } else {
            abort(403, 'Cannot modify permissions for this role.');
        }

        if (in_array($role->name, ['platform_super_admin', 'chamber_owner'], true) && ChamberRoles::isCustomRoleName($role->name, $chamberId) === false) {
            abort(403, 'System roles cannot have permissions changed via this API.');
        }

        $valid = Permission::query()->whereIn('name', $permissionNames)->pluck('name')->all();
        $role->syncPermissions($valid);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role->load('permissions');
    }

    /**
     * @param  list<string>  $roleNames
     */
    public function assignRolesToUser(User $target, int $chamberId, array $roleNames): User
    {
        abort_unless($target->belongsToChamber($chamberId), 422, 'User is not a member of this chamber.');

        foreach ($roleNames as $name) {
            abort_if(in_array($name, ChamberRoles::blockedAssignmentRoles(), true), 403, 'Cannot assign platform privileged roles.');
            if ($name === 'platform_super_admin') {
                abort(403);
            }
        }

        $resolved = [];
        foreach ($roleNames as $name) {
            if (ChamberRoles::isCustomRoleName($name, $chamberId)) {
                $resolved[] = $name;
            } elseif (in_array($name, ChamberRoles::ASSIGNABLE_SYSTEM_ROLES, true)) {
                $resolved[] = $name;
            } else {
                abort(422, "Role [{$name}] cannot be assigned.");
            }
        }

        // Keep roles from other chambers' custom prefixes; replace system + this chamber custom
        $keep = $target->roles->filter(function (Role $role) use ($chamberId) {
            if (in_array($role->name, ChamberRoles::SYSTEM_ROLE_NAMES, true)) {
                return false;
            }

            return ! ChamberRoles::isCustomRoleName($role->name, $chamberId);
        })->pluck('name')->all();

        $target->syncRoles(array_values(array_unique(array_merge($keep, $resolved))));

        return $target->load('roles');
    }

    /**
     * @return list<string>
     */
    public function effectivePermissions(User $user, int $chamberId): array
    {
        $permissions = $user->getPermissionsViaRoles()->pluck('name')
            ->merge($user->getDirectPermissions()->pluck('name'));

        foreach ($user->roles as $role) {
            if (ChamberRoles::isCustomRoleName($role->name, $chamberId)) {
                continue;
            }
            if (in_array($role->name, ChamberRoles::ASSIGNABLE_SYSTEM_ROLES, true) || $role->name === 'chamber_owner') {
                $permissions = $permissions->merge($role->permissions->pluck('name'));
            }
        }

        return $permissions->unique()->sort()->values()->all();
    }

    /**
     * @return array<string, list<array{name: string, label: string}>>
     */
    public function permissionsMatrix(): array
    {
        $matrix = [];
        foreach (ChamberRoles::permissionGroups() as $module => $names) {
            $matrix[$module] = collect($names)->map(fn (string $name) => [
                'name' => $name,
                'label' => ucwords(str_replace(['.', '_'], ' ', $name)),
            ])->all();
        }

        return $matrix;
    }

    /**
     * @return array<string, mixed>
     */
    private function rolePayload(Role $role, int $chamberId): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'label' => ChamberRoles::displayLabel($role->name, $chamberId),
            'is_system' => ! ChamberRoles::isCustomRoleName($role->name, $chamberId),
            'is_deletable' => ChamberRoles::roleIsDeletable($role, $chamberId),
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ];
    }

    public function assertChamberMember(int $userId, int $chamberId): User
    {
        $member = ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->where('user_id', $userId)
            ->firstOrFail();

        return $member->user;
    }
}