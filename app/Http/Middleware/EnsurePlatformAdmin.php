<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_platform_admin) {
            abort(403, 'Platform administrator access required.');
        }

        // When 2FA is enabled system-wide, platform admins must confirm TOTP first.
        // Allow enrollment/status endpoints so setup can complete.
        if ((bool) config('features.two_factor', false)
            && $user->two_factor_confirmed_at === null
            && ! app()->environment('testing')) {
            $path = trim($request->path(), '/');
            $allowedWithoutTotp = str_starts_with($path, 'api/v1/auth/two-factor')
                || str_starts_with($path, 'api/v1/auth/logout')
                || $path === 'api/v1/auth/me';

            if (! $allowedWithoutTotp) {
                abort(403, 'Platform Super Admin must enroll TOTP 2FA before accessing platform administration.');
            }
        }

        return $next($request);
    }
}
