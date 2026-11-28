<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PracticeAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PracticeAnalyticsController extends Controller
{
    public function __construct(private readonly PracticeAnalyticsService $analytics) {}

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('dashboard.view') || $request->user()?->can('reports.view'), 403);

        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'advocate_id' => $request->integer('advocate_id') ?: null,
            'matter_id' => $request->integer('matter_id') ?: null,
        ];

        return response()->json([
            'data' => $this->analytics->dashboard((int) app('current_chamber_id'), $filters),
        ]);
    }
}
