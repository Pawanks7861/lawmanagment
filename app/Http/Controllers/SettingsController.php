<?php

namespace App\Http\Controllers;

use App\Policies\Concerns\ChamberFinanceAccess;
use App\Services\ChamberRoleService;
use App\Support\ChamberRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller
{
    use ChamberFinanceAccess;

    public function __construct(private readonly ChamberRoleService $roles) {}

    public function index(Request $request): Response
    {
        $chamber = $request->user()->currentChamber;

        return Inertia::render('Settings/Index', [
            'chamber' => $chamber ? [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'slug' => $chamber->slug,
                'country' => $chamber->country,
                'is_active' => (bool) $chamber->is_active,
            ] : null,
            'user' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'designation' => $request->user()->designation,
                'is_platform_admin' => (bool) $request->user()->is_platform_admin,
            ],
        ]);
    }

    public function roles(): Response
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Settings/Roles', [
            'roles' => $this->roles->listRoles($chamberId),
            'permissionGroups' => $this->roles->permissionsMatrix(),
            'canManage' => true,
        ]);
    }

    public function createRole(): Response
    {
        $this->authorizeSettings();

        return Inertia::render('Settings/RoleCreate', [
            'permissionGroups' => $this->roles->permissionsMatrix(),
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:64'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        $role = $this->roles->createCustomRole($chamberId, $data['slug']);
        if (! empty($data['permissions'])) {
            $this->roles->syncRolePermissions($role, $chamberId, $data['permissions']);
        }

        return redirect()->route('settings.roles')->with('success', 'Custom role created.');
    }

    public function editRole(Role $role): Response
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);

        return Inertia::render('Settings/RoleEdit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => ChamberRoles::displayLabel($role->name, $chamberId),
                'slug' => ChamberRoles::isCustomRoleName($role->name, $chamberId)
                    ? substr($role->name, strlen(ChamberRoles::customPrefix($chamberId)))
                    : $role->name,
                'is_system' => ! ChamberRoles::isCustomRoleName($role->name, $chamberId),
                'is_deletable' => ChamberRoles::roleIsDeletable($role, $chamberId),
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ],
            'permissionGroups' => $this->roles->permissionsMatrix(),
        ]);
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);

        $data = $request->validate([
            'slug' => ['nullable', 'string', 'max:64'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        if (ChamberRoles::isCustomRoleName($role->name, $chamberId) && ! empty($data['slug'])) {
            $role = $this->roles->updateCustomRole($role, $chamberId, $data['slug']);
        }

        if (array_key_exists('permissions', $data) && ChamberRoles::isCustomRoleName($role->name, $chamberId)) {
            $this->roles->syncRolePermissions($role, $chamberId, $data['permissions'] ?? []);
        }

        return redirect()->route('settings.roles')->with('success', 'Role updated.');
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);
        $this->roles->deleteCustomRole($role, $chamberId);

        return redirect()->route('settings.roles')->with('success', 'Role deleted.');
    }

    private function authorizeSettings(): void
    {
        $user = request()->user();
        if (! $user->can('settings.manage') && ! $this->isChamberOwner($user)) {
            abort(403);
        }
    }

    private function assertRoleVisible(Role $role, int $chamberId): void
    {
        if (ChamberRoles::isCustomRoleName($role->name, $chamberId)) {
            return;
        }

        if (in_array($role->name, ChamberRoles::ASSIGNABLE_SYSTEM_ROLES, true)) {
            return;
        }

        abort(404);
    }
}
