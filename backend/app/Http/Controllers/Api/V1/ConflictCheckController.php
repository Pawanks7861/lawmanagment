<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ConflictCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConflictCheckController extends Controller
{
    public function __construct(private readonly ConflictCheckService $conflictCheckService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('create', Client::class);

        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $result = $this->conflictCheckService->search(app('current_chamber_id'), $request->string('q')->toString());

        return response()->json([
            'data' => $result['possible_matches'],
            'meta' => [
                'disclaimer' => $result['disclaimer'],
                'query' => $request->string('q')->toString(),
            ],
        ]);
    }
}