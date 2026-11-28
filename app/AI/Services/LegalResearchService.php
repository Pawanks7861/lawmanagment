<?php

namespace App\AI\Services;

use App\Models\AiGenerationRequest;
use App\Models\AiResearchSource;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LegalResearchService
{
    public function __construct(private readonly AIOrchestrator $orchestrator) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function research(User $user, array $input): AiGenerationRequest
    {
        $chamberId = (int) (app('current_chamber_id') ?? $user->current_chamber_id);
        $question = trim((string) ($input['question'] ?? ''));
        if ($question === '') {
            throw ValidationException::withMessages(['question' => 'Research question is required.']);
        }

        $query = AiResearchSource::query()
            ->where('chamber_id', $chamberId)
            ->where('is_active', true);

        if (! empty($input['source_ids']) && is_array($input['source_ids'])) {
            $query->whereIn('id', $input['source_ids']);
        }
        if (! empty($input['jurisdiction'])) {
            $query->where('jurisdiction', $input['jurisdiction']);
        }

        $rows = $query->orderByDesc('id')->limit(20)->get();
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'sources' => 'No authorized research sources are configured for this chamber. Register statutes/judgments or upload authorized materials before researching. This platform does not include a comprehensive Indian case-law database.',
            ]);
        }

        $needle = mb_strtolower(mb_substr($question, 0, 80));
        $ranked = $rows->sortByDesc(function (AiResearchSource $src) use ($needle) {
            $hay = mb_strtolower(($src->title ?? '').' '.($src->body_text ?? '').' '.($src->citation ?? ''));

            return str_contains($hay, $needle) ? 2 : (similar_text($needle, mb_substr($hay, 0, 120)) / 100);
        })->take(8)->values();

        $sources = [];
        foreach ($ranked as $src) {
            $extract = mb_substr((string) ($src->body_text ?: $src->title), 0, 600);
            $sources[] = [
                'source_id' => 'research:'.$src->id,
                'research_source_id' => $src->id,
                'label' => $src->title,
                'citation' => $src->citation,
                'court' => $src->court,
                'date' => optional($src->decision_or_publication_date)->toDateString(),
                'version_label' => $src->version_label,
                'statute_code' => $src->statute_code,
                'external_url' => $src->external_url,
                'document_id' => $src->document_id,
                'extract' => $extract,
                'verified' => true,
            ];
        }

        $blob = collect($sources)->map(function ($s) {
            return "[{$s['source_id']}] {$s['label']} | {$s['citation']} | {$s['date']}\n{$s['extract']}";
        })->implode("\n---\n");

        $messages = [[
            'role' => 'user',
            'content' => "Indian legal research question (advocate review required):\n{$question}\n\n"
                ."Use ONLY the authorized sources below. Do not invent cases or sections.\n"
                ."Do not assume the newest statute governs every historical scenario; note commencement/transition uncertainty.\n"
                ."If sources are insufficient, state limitations. Do not claim a case remains good law without verification support.\n\n"
                ."AUTHORIZED SOURCES:\n{$blob}",
        ]];

        return $this->orchestrator->run(
            user: $user,
            feature: 'research',
            messages: $messages,
            sourceHints: $sources,
            matterId: $input['matter_id'] ?? null,
            idempotencyKey: $input['idempotency_key'] ?? null,
        );
    }
}
