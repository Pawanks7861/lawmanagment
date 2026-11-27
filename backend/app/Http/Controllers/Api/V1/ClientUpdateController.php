<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Portal\Enums\ClientUpdateStatus;
use App\Domain\Portal\Services\ClientUpdateTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Models\ClientUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientUpdateController extends Controller
{
    public function __construct(private readonly ClientUpdateTransitionService $transitions) {}

    public function index(Request $request): JsonResponse
    {
        $updates = ClientUpdate::query()
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json(['data' => $updates]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
        ]);

        $update = ClientUpdate::create(array_merge($validated, [
            'chamber_id' => app('current_chamber_id'),
            'visible_to_client' => false,
            'status' => ClientUpdateStatus::Draft->value,
            'created_by' => $request->user()->id,
        ]));

        return response()->json(['data' => $update], 201);
    }

    public function approve(Request $request, ClientUpdate $clientUpdate): JsonResponse
    {
        $clientUpdate = $this->transitions->publish(
            $clientUpdate,
            TransitionContext::fromRequest($request->user()->id, 'client_update.approve')
        );

        return response()->json(['data' => $clientUpdate]);
    }
}