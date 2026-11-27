<?php

namespace App\Http\Controllers\Api\V1\Auth\TwoFactor;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorManageController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['nullable', 'string'],
            'code' => ['nullable', 'string'],
        ]);

        if (empty($validated['password']) && empty($validated['code'])) {
            throw ValidationException::withMessages([
                'password' => ['Provide your password or an authentication code.'],
            ]);
        }

        $this->twoFactor->disable(
            $request->user(),
            $validated['password'] ?? null,
            $validated['code'] ?? null,
        );

        return response()->json(['message' => 'Two-factor authentication disabled.']);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! $request->user()->password || ! \Illuminate\Support\Facades\Hash::check($request->string('password')->toString(), $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => ['The password is incorrect.'],
            ]);
        }

        $result = $this->twoFactor->regenerateRecoveryCodes($request->user());

        return response()->json([
            'message' => 'Recovery codes regenerated. Store them securely; they will not be shown again.',
            'recovery_codes' => $result['recovery_codes'],
        ]);
    }
}