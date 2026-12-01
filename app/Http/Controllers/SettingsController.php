<?php

namespace App\Http\Controllers;

use App\Models\Chamber;
use App\Policies\Concerns\ChamberFinanceAccess;
use App\Rules\SafeEmail;
use App\Services\ChamberRoleService;
use App\Support\ChamberRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        $user = $request->user();

        return Inertia::render('Settings/Index', [
            'chamber' => $chamber ? [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'slug' => $chamber->slug,
                'email' => $chamber->email,
                'phone' => $chamber->phone,
                'address' => $chamber->address,
                'city' => $chamber->city,
                'state' => $chamber->state,
                'pin_code' => $chamber->pin_code,
                'country' => $chamber->country,
                'bar_registration' => $chamber->bar_registration,
                'is_active' => (bool) $chamber->is_active,
            ] : null,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'designation' => $user->designation,
                'is_platform_admin' => (bool) $user->is_platform_admin,
            ],
            'canManageChamber' => $user->can('settings.manage') || $this->isChamberOwner($user),
        ]);
    }

    public function updateChamber(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $chamber = $request->user()->currentChamber;
        abort_unless($chamber instanceof Chamber, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:64',
                'alpha_dash',
                Rule::unique('chambers', 'slug')->ignore($chamber->id),
            ],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:255'],
            'bar_registration' => ['nullable', 'string', 'max:255'],
        ]);

        $chamber->update($data);

        return redirect()->route('settings.index')->with('success', 'Chamber details updated.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'max:255',
                new SafeEmail,
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update($data);

        return redirect()->route('settings.index')->with('success', 'Profile updated.');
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
