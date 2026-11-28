<?php

namespace App\Http\Controllers\Api\V1\Auth\TwoFactor;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorSetupController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function store(Request $request): JsonResponse
    {
        $payload = $this->twoFactor->beginSetup($request->user());

        return response()->json([
            'message' => 'Scan the QR code with your authenticator app, then confirm with a code.',
            'otpauth_url' => $payload['otpauth_url'],
            'qr_code_svg' => $payload['qr_code_svg'],
            'secret' => $payload['secret'],
        ]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $result = $this->twoFactor->confirmSetup($request->user(), $validated['code']);

        return response()->json([
            'message' => 'Two-factor authentication enabled.',
            'recovery_codes' => $result['recovery_codes'],
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $systemEnabled = $this->twoFactor->systemEnabled();

        return response()->json([
            'system_enabled' => $systemEnabled,
            'enabled' => $systemEnabled && $this->twoFactor->isEnabled($user),
            'confirmed_at' => $systemEnabled ? $user->two_factor_confirmed_at : null,
            'has_pending_setup' => $systemEnabled
                && $user->two_factor_secret !== null
                && $user->two_factor_confirmed_at === null,
        ]);
    }
}