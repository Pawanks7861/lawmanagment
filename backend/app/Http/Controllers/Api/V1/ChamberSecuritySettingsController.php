<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ChamberSecuritySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChamberSecuritySettingsController extends Controller
{
    public function __construct(private readonly ChamberSecuritySettings $securitySettings) {}

    public function show(Request $request): JsonResponse
    {
        $chamberId = app('current_chamber_id');

        return response()->json([
            'data' => [
                'require_two_factor' => $this->securitySettings->requireTwoFactor($chamberId),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! $request->user()->can('settings.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'require_two_factor' => ['required', 'boolean'],
        ]);

        $chamberId = app('current_chamber_id');
        $this->securitySettings->setRequireTwoFactor($chamberId, $validated['require_two_factor']);

        return response()->json([
            'message' => (bool) config('features.two_factor', false)
                ? 'Security settings updated.'
                : 'Two-factor authentication is disabled for this deployment.',
            'data' => [
                'require_two_factor' => $this->securitySettings->requireTwoFactor($chamberId),
                'system_enabled' => (bool) config('features.two_factor', false),
            ],
        ]);
    }
}