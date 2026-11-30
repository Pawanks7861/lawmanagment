<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Task;
use App\Support\FrontendUrl;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|SymfonyResponse
    {
        if (FrontendUrl::isExternal()) {
            return redirect()->away(FrontendUrl::dashboard());
        }

        $user = $request->user();
        $chamberId = (int) (app()->bound('current_chamber_id')
            ? app('current_chamber_id')
            : $user->current_chamber_id);

        $counts = [
            'clients' => 0,
            'matters' => 0,
            'open_matters' => 0,
            'upcoming_hearings' => 0,
            'pending_tasks' => 0,
            'documents' => 0,
            'invoices' => 0,
        ];

        $upcomingHearings = [];

        if ($chamberId > 0) {
            $counts = [
                'clients' => Client::forChamber($chamberId)->count(),
                'matters' => Matter::forChamber($chamberId)->count(),
                'open_matters' => Matter::forChamber($chamberId)->where('status', 'open')->count(),
                'upcoming_hearings' => Hearing::forChamber($chamberId)
                    ->where('scheduled_at', '>=', now())
                    ->count(),
                'pending_tasks' => Task::forChamber($chamberId)->where('status', 'pending')->count(),
                'documents' => Document::forChamber($chamberId)->count(),
                'invoices' => Invoice::forChamber($chamberId)->count(),
            ];

            $upcomingHearings = Hearing::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')
                ->limit(8)
                ->get()
                ->map(fn (Hearing $hearing) => [
                    'id' => $hearing->id,
                    'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                    'hearing_type' => $hearing->hearing_type,
                    'status' => $hearing->status,
                    'matter' => [
                        'id' => $hearing->matter?->id,
                        'title' => $hearing->matter?->title,
                        'matter_number' => $hearing->matter?->matter_number,
                    ],
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Dashboard', [
            'userName' => $user->name,
            'counts' => $counts,
            'upcomingHearings' => $upcomingHearings,
        ]);
    }
}
