<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Policies\Concerns\ChamberFinanceAccess;
use App\Services\ChamberRoleService;
use App\Support\ChamberRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class ChamberRoleController extends Controller
{
    use ChamberFinanceAccess;

    public function __construct(private readonly ChamberRoleService $roles) {}

    public function permissions(): JsonResponse
    {
        $this->authorizeSettings();

        return response()->json(['data' => $this->roles->permissionsMatrix()]);
    }

    public function index(): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');

        $payload = collect($this->roles->listRoles($chamberId))
            ->map(function (array $row) {
                $role = Role::find($row['id']);
                if ($role) {
                    $row['permissions'] = $role->permissions->pluck('name')->values()->all();
                }

                return $row;
            });

        return response()->json(['data' => $payload]);
    }

    public function store(Request $request): JsonResponse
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

        return response()->json([
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => ChamberRoles::displayLabel($role->name, $chamberId),
            ],
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);

        return response()->json([
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => ChamberRoles::displayLabel($role->name, $chamberId),
                'is_system' => ! ChamberRoles::isCustomRoleName($role->name, $chamberId),
                'permissions' => $role->permissions->pluck('name'),
            ],
        ]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);

        $data = $request->validate(['slug' => ['required', 'string', 'max:64']]);
        $role = $this->roles->updateCustomRole($role, $chamberId, $data['slug']);

        return response()->json(['data' => ['id' => $role->id, 'name' => $role->name]]);
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);
        $this->roles->deleteCustomRole($role, $chamberId);

        return response()->json([], 204);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        $this->assertRoleVisible($role, $chamberId);

        abort_if(
            ! ChamberRoles::isCustomRoleName($role->name, $chamberId),
            403,
            'Only custom chamber roles can sync permissions via this endpoint.'
        );

        $data = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string'],
        ]);

        $role = $this->roles->syncRolePermissions($role, $chamberId, $data['permissions']);

        return response()->json([
            'data' => ['permissions' => $role->permissions->pluck('name')],
        ]);
    }

    public function assignUserRoles(Request $request, User $user): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');

        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string'],
        ]);

        if ($user->is_platform_admin) {
            abort(403, 'Cannot modify platform administrator roles.');
        }

        $user = $this->roles->assignRolesToUser($user, $chamberId, $data['roles']);

        return response()->json([
            'data' => [
                'user_id' => $user->id,
                'roles' => $user->getRoleNames()->values()->all(),
            ],
        ]);
    }

    public function effectivePermissions(User $user): JsonResponse
    {
        $this->authorizeSettings();
        $chamberId = (int) app('current_chamber_id');
        abort_unless($user->belongsToChamber($chamberId), 404);

        return response()->json([
            'data' => [
                'permissions' => $this->roles->effectivePermissions($user, $chamberId),
            ],
        ]);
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