<?php

namespace App\Http\Controllers;

use App\Models\ChamberMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Team/Index', [
            'members' => ChamberMember::query()
                ->where('chamber_id', $chamberId)
                ->with(['user:id,name,email,designation,status'])
                ->orderByDesc('is_owner')
                ->get(['id', 'chamber_id', 'user_id', 'designation', 'is_owner', 'status', 'joined_at']),
        ]);
    }
}
