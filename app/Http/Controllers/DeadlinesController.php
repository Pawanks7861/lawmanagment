<?php

namespace App\Http\Controllers;

use App\Models\LegalDeadline;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeadlinesController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Deadlines/Index', [
            'deadlines' => LegalDeadline::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->orderBy('due_date')
                ->limit(100)
                ->get(['id', 'matter_id', 'title', 'due_date', 'deadline_type', 'status', 'verification_status']),
        ]);
    }
}
