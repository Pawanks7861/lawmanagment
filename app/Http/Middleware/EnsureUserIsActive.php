<?php

namespace App\Http\Middleware;

use App\Domain\Auth\Services\UserAccountStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(private readonly UserAccountStatusService $accountStatus) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $status = $this->accountStatus->current($user);
        if (! $status->canAuthenticate()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Your account is not active.',
                    'code' => 'account_inactive',
                    'status' => $status->value,
                ], 403);
            }

            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not active.',
            ]);
        }

        return $next($request);
    }
}