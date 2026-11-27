<?php

namespace App\AI\Services;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Matter;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AIConversationService
{
    public function __construct(
        private readonly AIOrchestrator $orchestrator,
        private readonly AuthorizedDocumentRetrievalService $retrieval,
        private readonly AIProviderManager $managers,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function start(User $user, array $input): AiConversation
    {
        if (! $this->managers->userMayUseAi($user)) {
            abort(403);
        }
        $chamberId = (int) (app('current_chamber_id') ?? $user->current_chamber_id);
        $matterId = $input['matter_id'] ?? null;
        if ($matterId) {
            $matter = Matter::query()->findOrFail($matterId);
            if (! Gate::forUser($user)->allows('view', $matter)) {
                abort(403);
            }
        }

        return AiConversation::create([
            'chamber_id' => $chamberId,
            'user_id' => $user->id,
            'matter_id' => $matterId,
            'court_case_id' => $input['court_case_id'] ?? null,
            'title' => $input['title'] ?? 'New conversation',
            'feature' => $input['feature'] ?? 'assistant',
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function ask(User $user, AiConversation $conversation, array $input): AiConversation
    {
        $this->assertAccess($user, $conversation);
        $message = trim((string) ($input['message'] ?? ''));
        if ($message === '') {
            throw ValidationException::withMessages(['message' => 'Message is required.']);
        }

        AiMessage::create([
            'chamber_id' => $conversation->chamber_id,
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $message,
        ]);

        $sources = [];
        if (! empty($input['document_ids']) && is_array($input['document_ids'])) {
            $sources = $this->retrieval->retrieveRelevant($user, $input['document_ids'], $message);
        }

        $history = $conversation->messages()->orderBy('id')->get(['role', 'content'])
            ->map(fn ($m) => ['role' => $m->role === 'assistant' ? 'assistant' : 'user', 'content' => $m->content])
            ->all();

        $generation = $this->orchestrator->run(
            user: $user,
            feature: 'assistant',
            messages: $history,
            sourceHints: $sources,
            matterId: $conversation->matter_id,
            conversationId: $conversation->id,
        );

        AiMessage::create([
            'chamber_id' => $conversation->chamber_id,
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $generation->output_text,
            'sources' => $generation->sources,
            'usage' => [
                'input_tokens' => $generation->input_tokens,
                'output_tokens' => $generation->output_tokens,
            ],
            'metadata' => [
                'generation_request_id' => $generation->id,
                'is_mock' => $generation->provider === 'mock',
                'disclaimer' => 'Draft AI assistance for advocate review — not legal advice.',
            ],
        ]);

        $conversation->update([
            'provider' => $generation->provider,
            'model' => $generation->model,
            'title' => $conversation->title === 'New conversation'
                ? mb_substr($message, 0, 80)
                : $conversation->title,
        ]);

        return $conversation->fresh(['messages', 'matter']);
    }

    public function assertAccess(User $user, AiConversation $conversation): void
    {
        if ($user->hasRole('client')) {
            abort(403, 'Client portal users cannot access internal AI conversations.');
        }
        if ((int) $conversation->user_id !== (int) $user->id
            && ! $user->hasRole('chamber_owner')
            && ! $user->can('ai.manage')) {
            abort(403);
        }
        if ((int) $conversation->chamber_id !== (int) (app('current_chamber_id') ?? $user->current_chamber_id)
            && ! $user->is_platform_admin) {
            abort(404);
        }
    }
}
