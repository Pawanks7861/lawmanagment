<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourtsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Settings/Courts', [
            'courts' => Court::forChamber($chamberId)
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name', 'court_type', 'city', 'state', 'is_active']),
        ]);
    }
}
