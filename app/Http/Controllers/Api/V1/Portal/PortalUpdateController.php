<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientUpdate;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalUpdateController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function index(Request $request): JsonResponse
    {
        $matterIds = $this->portal->mattersQuery($request->user())->pluck('id');

        if ($request->filled('matter_id')) {
            if (! $this->portal->hasMatterAccess($request->user(), $request->integer('matter_id'))) {
                abort(404);
            }
        }

        $updates = ClientUpdate::query()
            ->whereIn('matter_id', $matterIds)
            ->where('visible_to_client', true)
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->orderByDesc('approved_at')
            ->paginate(30);

        return response()->json(['data' => $updates]);
    }
}