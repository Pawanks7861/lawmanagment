<?php

namespace App\AI\Services;

use App\AI\DTOs\AIGenerationRequest;
use App\AI\DTOs\AIGenerationResult;
use App\Models\AiGenerationRequest as AiGenerationRequestModel;
use App\Models\AiSetting;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AIOrchestrator
{
    public function __construct(
        private readonly AIProviderManager $managers,
        private readonly AIUsageService $usage,
        private readonly AuthorizedDocumentRetrievalService $retrieval,
    ) {}

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $sourceHints
     * @param  array<string, mixed>  $inputMeta
     */
    public function run(
        User $user,
        string $feature,
        array $messages,
        array $sourceHints = [],
        ?Model $subject = null,
        ?int $matterId = null,
        ?int $documentId = null,
        ?int $conversationId = null,
        ?string $idempotencyKey = null,
        ?string $systemInstruction = null,
    ): AiGenerationRequestModel {
        if (! $this->managers->userMayUseAi($user)) {
            abort(403, 'Not permitted to use AI features.');
        }

        $chamberId = (int) (app('current_chamber_id') ?? $user->current_chamber_id);
        $settings = $this->managers->settingsForChamber($chamberId);
        $this->managers->assertFeature($settings, $feature);
        $this->usage->assertWithinQuota($settings, $user);

        if ($idempotencyKey) {
            $existing = AiGenerationRequestModel::query()
                ->where('chamber_id', $chamberId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $chars = strlen(json_encode($messages) ?: '');
        if ($chars > $settings->max_input_chars) {
            throw ValidationException::withMessages(['ai' => 'Input exceeds chamber max_input_chars limit.']);
        }

        $requestRow = AiGenerationRequestModel::create([
            'chamber_id' => $chamberId,
            'user_id' => $user->id,
            'feature' => $feature,
            'status' => 'running',
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'matter_id' => $matterId,
            'document_id' => $documentId,
            'conversation_id' => $conversationId,
            'input_meta' => array_merge([
                'message_count' => count($messages),
                'source_count' => count($sourceHints),
            ], []),
            'idempotency_key' => $idempotencyKey,
            'provider' => $settings->provider,
            'model' => $settings->model,
        ]);

        try {
            $provider = $this->managers->resolve($settings);
            $result = $provider->generate(new AIGenerationRequest(
                feature: $feature,
                messages: $messages,
                maxOutputChars: (int) $settings->max_output_chars,
                sourceHints: $sourceHints,
                systemInstruction: $systemInstruction,
            ));

            $validatedSources = $this->retrieval->validateSources($sourceHints, $result->sources);

            $requestRow->update([
                'status' => 'completed',
                'output_text' => $result->text,
                'output_structured' => $result->structured,
                'sources' => $validatedSources,
                'input_tokens' => $result->usage['input_tokens'] ?? null,
                'output_tokens' => $result->usage['output_tokens'] ?? null,
                'provider' => $result->provider,
                'model' => $result->model,
            ]);

            $this->usage->record($settings, $user, $feature, true, $result->usage, $chars, $requestRow);
            $this->audit($chamberId, $user->id, 'ai.generation.completed', $requestRow, [
                'feature' => $feature,
                'provider' => $result->provider,
                'is_mock' => $result->isMock,
            ]);

            return $requestRow->fresh();
        } catch (\Throwable $e) {
            $requestRow->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
            $this->usage->record($settings, $user, $feature, false, null, $chars, $requestRow, 'provider_error');
            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }
    }

    private function audit(int $chamberId, int $userId, string $event, Model $model, array $new): void
    {
        AuditLog::create([
            'chamber_id' => $chamberId,
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => null,
            'new_values' => $new,
            'ip_address' => request()?->ip(),
        ]);
    }
}
