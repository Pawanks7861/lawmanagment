<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user?->loadMissing('currentChamber');

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name', 'Advocate Suite'),
                'frontend_url' => rtrim((string) config('app.frontend_url'), '/'),
                'url' => rtrim((string) config('app.url'), '/'),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'designation' => $user->designation,
                    'is_platform_admin' => (bool) $user->is_platform_admin,
                    'current_chamber_id' => $user->current_chamber_id,
                    'status' => $user->status?->value ?? $user->status,
                ] : null,
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->values()->all() : [],
            ],
            'current_chamber' => $user?->currentChamber
                ? [
                    'id' => $user->currentChamber->id,
                    'name' => $user->currentChamber->name,
                    'slug' => $user->currentChamber->slug,
                ]
                : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
