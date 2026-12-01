<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamber = $request->user()->currentChamber;

        return Inertia::render('Settings/Index', [
            'chamber' => $chamber ? [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'slug' => $chamber->slug,
                'country' => $chamber->country,
                'is_active' => (bool) $chamber->is_active,
            ] : null,
            'user' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'designation' => $request->user()->designation,
                'is_platform_admin' => (bool) $request->user()->is_platform_admin,
            ],
        ]);
    }

    public function roles(Request $request): Response
    {
        return Inertia::render('Settings/Roles', [
            'roles' => Role::query()
                ->withCount('permissions')
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name'])
                ->map(fn (Role $role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions_count' => $role->permissions_count,
                ]),
        ]);
    }
}
