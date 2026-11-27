<?php

namespace App\Http\Controllers\Api\V1\AI;

use App\AI\Services\AIConversationService;
use App\AI\Services\AIProviderManager;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiConversationController extends Controller
{
    public function __construct(
        private readonly AIConversationService $conversations,
        private readonly AIProviderManager $managers,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayUseAi($request->user()), 403);
        $rows = AiConversation::query()
            ->with(['matter:id,title,matter_number'])
            ->when(! $request->user()->hasRole('chamber_owner'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where('title', 'like', $term);
            })
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'feature' => ['nullable', 'string', 'max:60'],
        ]);

        return response()->json(['data' => $this->conversations->start($request->user(), $data)], 201);
    }

    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->conversations->assertAccess($request->user(), $conversation);
        $conversation->load(['messages', 'matter:id,title,matter_number']);

        return response()->json(['data' => $conversation]);
    }

    public function ask(Request $request, AiConversation $conversation): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:8000'],
            'document_ids' => ['nullable', 'array'],
            'document_ids.*' => ['integer', 'exists:documents,id'],
        ]);

        try {
            $updated = $this->conversations->ask($request->user(), $conversation, $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }

    public function destroy(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->conversations->assertAccess($request->user(), $conversation);
        $conversation->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}
