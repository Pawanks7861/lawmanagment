<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreClientRequest;
use App\Http\Requests\Api\V1\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function __construct(private readonly ClientService $clientService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        $sortable = ['name', 'client_number', 'created_at', 'city'];
        $sort = in_array($request->string('sort')->toString(), $sortable, true)
            ? $request->string('sort')->toString()
            : 'created_at';
        $direction = $request->string('direction')->lower()->toString() === 'asc' ? 'asc' : 'desc';

        $query = Client::query()
            ->with(['assignedAdvocate:id,name'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('client_number', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('client_type'), fn ($q) => $q->where('client_type', $request->string('client_type')))
            ->when($request->filled('onboarding_status'), fn ($q) => $q->where('onboarding_status', $request->string('onboarding_status')))
            ->when($request->filled('assigned_advocate_id'), fn ($q) => $q->where('assigned_advocate_id', $request->integer('assigned_advocate_id')))
            ->when($request->boolean('archived'), fn ($q) => $q->onlyTrashed(), fn ($q) => $q->withoutTrashed())
            ->orderBy($sort, $direction);

        $paginator = $query->paginate(30)->appends($request->query());

        return ClientResource::collection($paginator)->additional([
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $this->authorize('create', Client::class);

        $chamberId = app('current_chamber_id');
        $duplicate = $this->clientService->findPossibleDuplicates($chamberId, $request->validated());
        $client = $this->clientService->create($chamberId, $request->validated(), $request->user()->id);

        return response()->json([
            'data' => ClientResource::make($client->load('assignedAdvocate')),
            'meta' => [
                'duplicate_check' => $duplicate,
            ],
        ], 201);
    }

    public function show(Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        return response()->json([
            'data' => ClientResource::make($client->load(['assignedAdvocate', 'creator'])),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $this->authorize('update', $client);

        $chamberId = app('current_chamber_id');
        $duplicate = $this->clientService->findPossibleDuplicates($chamberId, $request->validated(), $client->id);
        $client->update($request->validated());

        return response()->json([
            'data' => ClientResource::make($client->fresh('assignedAdvocate')),
            'meta' => [
                'duplicate_check' => $duplicate,
            ],
        ]);
    }

    public function archive(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);

        $client->delete();

        return response()->json([
            'data' => ClientResource::make($client),
            'meta' => ['archived' => true],
        ]);
    }
}