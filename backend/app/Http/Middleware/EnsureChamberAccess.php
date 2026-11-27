<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureChamberAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if ($user->is_platform_admin && $request->hasHeader('X-Chamber-Id')) {
            app()->instance('current_chamber_id', (int) $request->header('X-Chamber-Id'));

            return $next($request);
        }

        if (! $user->current_chamber_id) {
            abort(403, 'No chamber context. Please select or join a chamber.');
        }

        app()->instance('current_chamber_id', $user->current_chamber_id);

        return $next($request);
    }
}