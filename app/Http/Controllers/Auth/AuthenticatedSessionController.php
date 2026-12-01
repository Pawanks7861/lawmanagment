<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\Services\UserAccountStatusService;
use App\Http\Controllers\Controller;
use App\Rules\SafeEmail;
use App\Support\HomePath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly UserAccountStatusService $accountStatus,
    ) {}

    public function create(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to(HomePath::for(Auth::user()));
        }

        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255', new SafeEmail],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if (! Auth::attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            $request->boolean('remember')
        )) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $user = $request->user();

        if (! $this->accountStatus->current($user)->canAuthenticate()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => ['This account cannot sign in in its current state.'],
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(HomePath::for($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
