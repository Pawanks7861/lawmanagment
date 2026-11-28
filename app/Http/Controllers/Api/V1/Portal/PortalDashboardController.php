<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientUpdate;
use App\Models\DocumentShare;
use App\Models\Hearing;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalDashboardController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $matterIds = $this->portal->mattersQuery($user)->pluck('id');

        return response()->json([
            'data' => [
                'matters_count' => $matterIds->count(),
                'shared_documents_count' => DocumentShare::query()
                    ->whereIn('document_id', function ($q) use ($matterIds) {
                        $q->select('id')->from('documents')->whereIn('matter_id', $matterIds);
                    })
                    ->where('shared_with_user_id', $user->id)
                    ->count(),
                'upcoming_hearings_count' => Hearing::query()
                    ->whereIn('matter_id', $matterIds)
                    ->where('client_portal_approved', true)
                    ->where('scheduled_at', '>=', now())
                    ->count(),
                'updates_count' => ClientUpdate::query()
                    ->whereIn('matter_id', $matterIds)
                    ->where('visible_to_client', true)
                    ->count(),
            ],
        ]);
    }
}