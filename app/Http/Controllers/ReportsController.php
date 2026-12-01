<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Reports/Index', [
            'summary' => [
                'clients' => Client::forChamber($chamberId)->count(),
                'matters' => Matter::forChamber($chamberId)->count(),
                'open_matters' => Matter::forChamber($chamberId)->where('status', 'open')->count(),
                'hearings_30d' => Hearing::forChamber($chamberId)
                    ->whereBetween('scheduled_at', [now(), now()->addDays(30)])
                    ->count(),
                'pending_tasks' => Task::forChamber($chamberId)->where('status', 'pending')->count(),
                'invoices' => Invoice::forChamber($chamberId)->count(),
            ],
        ]);
    }
}
