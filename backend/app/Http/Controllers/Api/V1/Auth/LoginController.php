<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Auth\Services\UserAccountStatusService;
use App\Http\Controllers\Controller;
use App\Rules\SafeEmail;
use App\Services\ChamberSecuritySettings;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly ChamberSecuritySettings $chamberSecurity,
        private readonly UserAccountStatusService $accountStatus,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255', new SafeEmail],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $this->ensureIsNotRateLimited($request);

        $remember = $credentials['remember'] ?? false;

        if (! Auth::attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            $remember
        )) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $this->accountStatus->current($user)->canAuthenticate()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => ['This account cannot sign in in its current state.'],
            ]);
        }

        if ($this->twoFactor->systemEnabled() && $this->twoFactor->isEnabled($user)) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->put('login.id', $user->id);
                $request->session()->put('login.remember', $remember);
                $request->session()->regenerate();
            }

            return response()->json([
                'message' => 'Two-factor authentication required.',
                'two_factor_required' => true,
            ]);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $payload = ['message' => 'Authenticated successfully.'];

        if ($this->twoFactor->systemEnabled()
            && $user->current_chamber_id !== null
            && $this->chamberSecurity->requireTwoFactor($user->current_chamber_id)
            && ! $this->twoFactor->isEnabled($user)) {
            $payload['two_factor_enrollment_required'] = true;
        }

        return response()->json($payload);
    }

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => [__('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ])],
        ]);
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
    }
}