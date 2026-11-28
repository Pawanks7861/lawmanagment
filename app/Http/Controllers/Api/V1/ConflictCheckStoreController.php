<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Client\Enums\ConflictCheckStatus;
use App\Domain\Client\Services\ConflictCheckTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ConflictCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConflictCheckStoreController extends Controller
{
    public function __construct(private readonly ConflictCheckTransitionService $transitions) {}

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Client::class);

        $data = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'search_query' => ['nullable', 'string', 'max:255'],
            'status' => [
                'required',
                Rule::in([
                    'potential_conflict',
                    'cleared',
                    'conflict_confirmed',
                    'resolved',
                ]),
            ],
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $chamberId = (int) app('current_chamber_id');

        $check = ConflictCheck::create([
            'chamber_id' => $chamberId,
            'matter_id' => $data['matter_id'] ?? null,
            'client_id' => $data['client_id'] ?? null,
            'status' => ConflictCheckStatus::PendingReview->value,
            'notes' => $data['search_query'] ?? null,
        ]);

        $check = $this->transitions->transition(
            $check,
            ConflictCheckStatus::from($data['status']),
            new TransitionContext(
                userId: $request->user()->id,
                reason: $data['reason'],
                source: 'conflict_check.store',
                metadata: ['search_query' => $data['search_query'] ?? null],
            )
        );

        return response()->json(['data' => $check], 201);
    }
}