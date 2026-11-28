<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMatterRequest;
use App\Http\Requests\Api\V1\UpdateMatterRequest;
use App\Http\Resources\MatterResource;
use App\Models\Matter;
use App\Services\MatterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MatterController extends Controller
{
    public function __construct(private readonly MatterService $matterService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Matter::class);

        $sortable = ['title', 'matter_number', 'created_at', 'status', 'opened_date'];
        $sort = in_array($request->string('sort')->toString(), $sortable, true)
            ? $request->string('sort')->toString()
            : 'created_at';
        $direction = $request->string('direction')->lower()->toString() === 'asc' ? 'asc' : 'desc';

        $query = Matter::query()
            ->with(['client:id,name,client_number', 'category:id,name', 'assignedAdvocate:id,name'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('matter_number', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('archived'), fn ($q) => $q->onlyTrashed(), fn ($q) => $q->withoutTrashed())
            ->orderBy($sort, $direction);

        $paginator = $query->paginate(30)->appends($request->query());

        return MatterResource::collection($paginator)->additional([
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreMatterRequest $request): JsonResponse
    {
        $this->authorize('create', Matter::class);

        $matter = $this->matterService->create(
            app('current_chamber_id'),
            $request->validated(),
            $request->user()->id
        );

        return response()->json(['data' => MatterResource::make($matter)], 201);
    }

    public function show(Matter $matter): JsonResponse
    {
        $this->authorize('view', $matter);

        $matter->load([
            'client',
            'category',
            'assignedAdvocate',
            'assignments.user',
            'matterParties.party',
            'notes.user',
            'courtCases.court',
            'events.creator',
        ]);

        return response()->json(['data' => MatterResource::make($matter)]);
    }

    public function update(UpdateMatterRequest $request, Matter $matter): JsonResponse
    {
        $this->authorize('update', $matter);

        $matter = $this->matterService->update(
            $matter,
            $request->validated(),
            $request->user()->id,
            $request->string('reason')->toString() ?: null
        );

        return response()->json(['data' => MatterResource::make($matter)]);
    }

    public function archive(Matter $matter): JsonResponse
    {
        $this->authorize('delete', $matter);

        $matter->delete();

        return response()->json([
            'data' => MatterResource::make($matter),
            'meta' => ['archived' => true],
        ]);
    }
}