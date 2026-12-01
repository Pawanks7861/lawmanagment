<?php

namespace App\Http\Middleware;

use App\Models\Chamber;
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

        $chamberId = $user->current_chamber_id;

        if (! $chamberId) {
            $chamberId = $user->chamberMemberships()
                ->where('status', 'active')
                ->value('chamber_id');

            if (! $chamberId && $user->is_platform_admin) {
                $chamberId = Chamber::query()->orderBy('id')->value('id');
            }

            if ($chamberId) {
                $user->forceFill(['current_chamber_id' => $chamberId])->save();
            }
        }

        if (! $chamberId) {
            abort(403, 'No chamber context. Please select or join a chamber.');
        }

        app()->instance('current_chamber_id', (int) $chamberId);

        return $next($request);
    }
}
