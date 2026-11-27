<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamProductivityController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->can('reports.view') || $user?->can('dashboard.view') || $user?->hasRole(['chamber_owner', 'advocate']), 403);

        $canViewAll = $user->hasRole(['chamber_owner']) || $user->can('settings.manage') || $user->can('reports.view');

        return response()->json([
            'data' => $this->reports->teamProductivity(
                (int) app('current_chamber_id'),
                (int) $user->id,
                $canViewAll
            ),
            'meta' => [
                'scope' => $canViewAll ? 'chamber' : 'self',
                'note' => 'Factual workload metrics only — not a competence ranking or employee surveillance score.',
            ],
        ]);
    }
}
