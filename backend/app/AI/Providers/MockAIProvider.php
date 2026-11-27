<?php

namespace App\AI\Providers;

use App\AI\Contracts\AIProviderInterface;
use App\AI\DTOs\AIGenerationRequest;
use App\AI\DTOs\AIGenerationResult;
use App\AI\DTOs\AIProviderConnectionResult;

class MockAIProvider implements AIProviderInterface
{
    public function key(): string
    {
        return 'mock';
    }

    public function testConnection(): AIProviderConnectionResult
    {
        return new AIProviderConnectionResult(
            true,
            'Mock AI provider ready (test data only — not legal analysis).',
            $this->key(),
            'mock-legal-v1',
        );
    }

    public function generate(AIGenerationRequest $request): AIGenerationResult
    {
        $sources = $request->sourceHints;
        $sourceLines = [];
        foreach ($sources as $i => $src) {
            $label = $src['label'] ?? $src['title'] ?? ('Source '.($i + 1));
            $extract = isset($src['extract']) ? mb_substr((string) $src['extract'], 0, 180) : '';
            $sourceLines[] = '- ['.($i + 1).'] '.$label.($extract !== '' ? ': "'.$extract.'…"' : '');
        }

        $structured = [
            'case_information' => [
                'note' => 'MOCK TEST DATA — not a court record.',
                'derived_from_sources' => count($sources) > 0,
            ],
            'main_findings' => [
                'This is a fictional mock summary for local QA.',
                'Only restates authorized source extracts when provided.',
            ],
            'court_directions' => $sources === []
                ? ['No source extracts were supplied; no directions asserted.']
                : ['Review directions only as stated in the cited extracts below.'],
            'important_dates' => [],
            'potential_next_actions' => [
                'Advocate should verify against the original document.',
                'Do not treat mock output as legal advice.',
            ],
            'verification_notes' => [
                'Provider mode: mock',
                'Citations outside supplied sources are not generated.',
            ],
        ];

        $text = "[MOCK AI — TEST DATA ONLY]\n"
            ."Feature: {$request->feature}\n\n"
            ."Structured draft summary generated from authorized context only.\n"
            ."This is not legal advice and must be reviewed by an advocate.\n\n"
            ."Sources used:\n"
            .($sourceLines !== [] ? implode("\n", $sourceLines) : "- None supplied; response is intentionally generic mock text.\n");

        return new AIGenerationResult(
            text: mb_substr($text, 0, $request->maxOutputChars),
            structured: $structured,
            sources: $sources,
            usage: [
                'input_tokens' => (int) ceil(strlen(json_encode($request->messages)) / 4),
                'output_tokens' => (int) ceil(strlen($text) / 4),
            ],
            provider: $this->key(),
            model: 'mock-legal-v1',
            isMock: true,
            warnings: [
                'Mock provider output is fictional test data and must never be presented as legal analysis in production.',
            ],
        );
    }
}
