<?php

namespace App\Http\Controllers\Api\V1\AI;

use App\AI\Services\AIProviderManager;
use App\AI\Services\AIUsageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiUsageController extends Controller
{
    public function __construct(
        private readonly AIProviderManager $managers,
        private readonly AIUsageService $usage,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayManageAi($request->user()) || $this->managers->userMayUseAi($request->user()), 403);
        $chamberId = (int) (app('current_chamber_id') ?? $request->user()->current_chamber_id);

        return response()->json(['data' => $this->usage->summary($chamberId)]);
    }
}
