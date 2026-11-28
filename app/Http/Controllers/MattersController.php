<?php

namespace App\Http\Controllers;

use App\Models\Matter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MattersController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        $matters = Matter::forChamber($chamberId)
            ->with(['client:id,name'])
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'matter_number', 'status', 'client_id', 'created_at']);

        return Inertia::render('Matters/Index', [
            'matters' => $matters,
        ]);
    }
}
