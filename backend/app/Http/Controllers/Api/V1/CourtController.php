<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCourtRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Models\Matter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourtController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Matter::class);

        $courts = Court::query()
            ->when($request->boolean('active_only', true), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return CourtResource::collection($courts);
    }

    public function store(StoreCourtRequest $request): JsonResponse
    {
        $this->authorize('create', Matter::class);

        $court = Court::create(array_merge($request->validated(), [
            'chamber_id' => app('current_chamber_id'),
        ]));

        return response()->json(['data' => CourtResource::make($court)], 201);
    }
}