<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use Inertia\Inertia;
use Inertia\Response;

class PlatformChambersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Platform/Chambers', [
            'chambers' => Chamber::query()
                ->withCount('members')
                ->latest()
                ->limit(200)
                ->get(['id', 'name', 'slug', 'is_active', 'city', 'created_at']),
        ]);
    }
}
