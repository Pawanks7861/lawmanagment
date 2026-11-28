<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourtSyncProposal;
use App\Models\ExternalSyncRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourtUpdatesDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pending = CourtSyncProposal::query()
            ->where('status', 'pending')
            ->with('courtCase:id,case_number,title,matter_id')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $failed = ExternalSyncRun::query()
            ->where('status', 'failed')
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'court_case_id', 'integration_connection_id', 'error_message', 'finished_at', 'created_at']);

        $newOrders = CourtSyncProposal::query()
            ->where('status', 'pending')
            ->where('category', 'order')
            ->count();

        return response()->json([
            'data' => [
                'pending_reviews' => $pending,
                'failed_syncs' => $failed,
                'new_orders_pending' => $newOrders,
                'pending_count' => $pending->count(),
            ],
            'meta' => [
                'note' => 'Provider updates are not official court confirmation until reviewed.',
            ],
        ]);
    }
}
