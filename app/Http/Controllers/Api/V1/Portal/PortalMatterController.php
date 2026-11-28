<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatterResource;
use App\Models\Matter;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortalMatterController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $matters = $this->portal->mattersQuery($request->user())
            ->with(['client:id,name', 'assignedAdvocate:id,name'])
            ->paginate(30);

        return MatterResource::collection($matters);
    }

    public function show(Request $request, Matter $matter): JsonResponse
    {
        if (! $this->portal->hasMatterAccess($request->user(), $matter->id)) {
            abort(404);
        }

        $matter->load(['client', 'assignedAdvocate', 'courtCases.court']);

        return response()->json(['data' => MatterResource::make($matter)]);
    }
}