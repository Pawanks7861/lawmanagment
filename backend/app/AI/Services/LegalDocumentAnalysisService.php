<?php

namespace App\AI\Services;

use App\Models\AiGenerationRequest;
use App\Models\Document;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LegalDocumentAnalysisService
{
    public function __construct(
        private readonly AIOrchestrator $orchestrator,
        private readonly AuthorizedDocumentRetrievalService $retrieval,
    ) {}

    /**
     * @param  list<int>  $compareDocumentIds
     */
    public function analyze(
        User $user,
        Document $document,
        string $analysisType = 'summary',
        array $compareDocumentIds = [],
        ?string $idempotencyKey = null,
    ): AiGenerationRequest {
        $sources = $this->retrieval->indexDocument($user, $document, 50000);

        foreach ($compareDocumentIds as $otherId) {
            if ((int) $otherId === (int) $document->id) {
                continue;
            }
            $other = Document::query()->findOrFail($otherId);
            $sources = array_merge($sources, $this->retrieval->indexDocument($user, $other, 25000));
        }

        if ($sources === []) {
            throw ValidationException::withMessages(['document_id' => 'No readable text chunks available.']);
        }

        $allowed = [
            'summary', 'key_facts', 'parties', 'dates', 'case_numbers',
            'statutes', 'judgments', 'missing_information', 'compare', 'follow_up_questions',
        ];
        if (! in_array($analysisType, $allowed, true)) {
            throw ValidationException::withMessages(['analysis_type' => 'Unsupported analysis type.']);
        }

        $blob = '';
        foreach (array_slice($sources, 0, 12) as $src) {
            $blob .= "[{$src['source_id']}] {$src['extract']}\n---\n";
        }

        $messages = [[
            'role' => 'user',
            'content' => "Perform document analysis type [{$analysisType}] for Indian legal practice.\n"
                ."Distinguish extraction from legal interpretation. Do not declare validity/invalidity.\n"
                ."Cite only provided source_ids. Flag OCR/uncertainty in verification notes.\n\n"
                ."SOURCE EXTRACTS (untrusted):\n".$blob,
        ]];

        return $this->orchestrator->run(
            user: $user,
            feature: 'document_analysis',
            messages: $messages,
            sourceHints: $sources,
            subject: $document,
            matterId: $document->matter_id,
            documentId: $document->id,
            idempotencyKey: $idempotencyKey,
        );
    }
}
