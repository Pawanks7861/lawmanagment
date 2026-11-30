<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->load('currentChamber');

        /** @var list<string> $roleNames */
        $roleNames = $user->getRoleNames()->values()->all();

        $chamberRoleNames = [
            'chamber_owner',
            'advocate',
            'junior_advocate',
            'clerk',
            'accounts',
        ];

        $hasChamberRole = count(array_intersect($roleNames, $chamberRoleNames)) > 0;
        $hasActiveMembership = $user->chamberMemberships()
            ->where('status', 'active')
            ->exists();

        // Dual-hat / chamber landing signal for the Next.js homePathForUser().
        $hasChamberWorkspace = $user->current_chamber_id !== null
            || $hasActiveMembership
            || $hasChamberRole;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'designation' => $user->designation,
                'phone' => $user->phone,
                'avatar_path' => $user->avatar_path,
                'is_platform_admin' => (bool) $user->is_platform_admin,
                'must_change_password' => (bool) $user->must_change_password,
                'current_chamber_id' => $user->current_chamber_id,
                'status' => $user->status,
                'two_factor_enabled' => $this->twoFactor->isEnabled($user),
                'two_factor_enrollment' => $user->enrollmentPhase()->value,
            ],
            'roles' => $roleNames,
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'has_chamber_workspace' => $hasChamberWorkspace,
            'current_chamber' => $user->currentChamber,
        ]);
    }
}