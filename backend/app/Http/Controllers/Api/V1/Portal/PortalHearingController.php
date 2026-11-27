<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\HearingResource;
use App\Models\Hearing;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortalHearingController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $matterIds = $this->portal->mattersQuery($request->user())->pluck('id');

        $hearings = Hearing::query()
            ->whereIn('matter_id', $matterIds)
            ->where('client_portal_approved', true)
            ->when($request->filled('matter_id'), function ($q) use ($request) {
                if (! $this->portal->hasMatterAccess($request->user(), $request->integer('matter_id'))) {
                    abort(404);
                }
                $q->where('matter_id', $request->integer('matter_id'));
            })
            ->orderBy('scheduled_at')
            ->paginate(30);

        return HearingResource::collection($hearings);
    }
}