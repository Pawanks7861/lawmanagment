<?php

namespace App\AI\Services;

use App\Models\AiGenerationRequest;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Matter;
use App\Models\User;
use App\Services\GenerateDocumentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LegalDraftingService
{
    public function __construct(
        private readonly AIOrchestrator $orchestrator,
        private readonly GenerateDocumentService $documents,
        private readonly AuthorizedDocumentRetrievalService $retrieval,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{generation: AiGenerationRequest, draft: GeneratedDocument|null}
     */
    public function draft(User $user, array $input): array
    {
        $matter = Matter::query()->findOrFail($input['matter_id']);
        if (! Gate::forUser($user)->allows('view', $matter)) {
            abort(403);
        }

        $template = null;
        $templateBody = '';
        if (! empty($input['document_template_id'])) {
            $template = DocumentTemplate::query()->findOrFail($input['document_template_id']);
            $templateBody = (string) $template->body;
        }

        $sources = [];
        foreach ($input['document_ids'] ?? [] as $docId) {
            $doc = \App\Models\Document::query()->findOrFail($docId);
            $sources = array_merge($sources, $this->retrieval->indexDocument($user, $doc, 20000));
        }

        $context = $this->documents->buildContext(
            $matter,
            $user,
            $input['overrides'] ?? [],
            $input['court_case_id'] ?? null
        );

        $type = $input['document_type'] ?? 'general_draft';
        $purpose = $input['purpose'] ?? '';
        $instructions = $input['instructions'] ?? '';

        $messages = [[
            'role' => 'user',
            'content' => "Draft a {$type} for advocate review as a DRAFT only.\n"
                ."Do not invent facts or citations. Mark missing facts clearly.\n"
                .'Matter context JSON: '.json_encode($context)."\n"
                ."Purpose: {$purpose}\nInstructions: {$instructions}\n"
                .($templateBody !== '' ? "Template body to adapt:\n{$templateBody}\n" : '')
                ."SOURCE EXTRACTS:\n".collect($sources)->map(fn ($s) => "[{$s['source_id']}] {$s['extract']}")->implode("\n"),
        ]];

        $generation = $this->orchestrator->run(
            user: $user,
            feature: 'drafting',
            messages: $messages,
            sourceHints: $sources,
            subject: $template,
            matterId: $matter->id,
            idempotencyKey: $input['idempotency_key'] ?? null,
        );

        $draft = null;
        if (! empty($input['save_draft']) && $template) {
            $draft = $this->documents->saveDraft(
                $template,
                $matter,
                $user,
                array_merge($context, ['ai_body' => $generation->output_text]),
                $input['title'] ?? ('AI Draft — '.$type),
                $input['court_case_id'] ?? null,
            );
            // Prefer AI body when template placeholders are insufficient.
            if ($generation->output_text) {
                $draft->update(['body' => $generation->output_text, 'status' => 'draft']);
            }
        } elseif (! empty($input['save_draft']) && ! $template) {
            $draft = GeneratedDocument::create([
                'chamber_id' => $matter->chamber_id,
                'matter_id' => $matter->id,
                'document_template_id' => null,
                'title' => $input['title'] ?? ('AI Draft — '.$type),
                'body' => $generation->output_text,
                'status' => 'draft',
                'context' => [
                    'ai_generated' => true,
                    'document_type' => $type,
                    'court_case_id' => $input['court_case_id'] ?? null,
                ],
                'generated_by' => $user->id,
            ]);
        }

        return ['generation' => $generation, 'draft' => $draft?->fresh()];
    }
}
