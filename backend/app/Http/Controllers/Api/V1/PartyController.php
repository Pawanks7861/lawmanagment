<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePartyRequest;
use App\Http\Resources\PartyResource;
use App\Models\Matter;
use App\Models\Party;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PartyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Matter::class);

        $query = Party::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where('name', 'like', $term);
            })
            ->orderBy('name');

        $paginator = $query->paginate(30)->appends($request->query());

        return PartyResource::collection($paginator)->additional([
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StorePartyRequest $request): JsonResponse
    {
        $this->authorize('create', Matter::class);

        $party = Party::create(array_merge($request->validated(), [
            'chamber_id' => app('current_chamber_id'),
        ]));

        return response()->json(['data' => PartyResource::make($party)], 201);
    }

    public function show(Party $party): JsonResponse
    {
        $this->authorize('viewAny', Matter::class);

        return response()->json(['data' => PartyResource::make($party)]);
    }
}