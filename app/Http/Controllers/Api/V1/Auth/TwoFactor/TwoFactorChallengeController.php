<?php

namespace App\Http\Controllers\Api\V1\Auth\TwoFactor;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function store(Request $request): JsonResponse
    {
        $loginId = $request->session()->get('login.id');

        if ($loginId === null) {
            throw ValidationException::withMessages([
                'code' => ['No pending login challenge. Sign in with your password first.'],
            ]);
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        if (empty($validated['code']) && empty($validated['recovery_code'])) {
            throw ValidationException::withMessages([
                'code' => ['Enter an authenticator code or recovery code.'],
            ]);
        }

        $user = User::query()->find($loginId);

        if ($user === null || $user->two_factor_confirmed_at === null) {
            $request->session()->forget(['login.id', 'login.remember']);

            throw ValidationException::withMessages([
                'code' => ['No pending login challenge. Sign in with your password first.'],
            ]);
        }

        $this->twoFactor->verifyLoginChallenge(
            $user,
            $validated['code'] ?? null,
            $validated['recovery_code'] ?? null,
        );

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget('login.id');

        Auth::login($user, $remember);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json(['message' => 'Authenticated successfully.']);
    }
}