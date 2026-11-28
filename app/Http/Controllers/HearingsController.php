<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HearingsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        $hearings = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number'])
            ->orderByDesc('scheduled_at')
            ->limit(100)
            ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'created_at']);

        return Inertia::render('Hearings/Index', [
            'hearings' => $hearings,
        ]);
    }
}
