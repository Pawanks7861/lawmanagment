<?php

namespace App\AI\DTOs;

final class AIGenerationRequest
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $sourceHints
     */
    public function __construct(
        public readonly string $feature,
        public readonly array $messages,
        public readonly int $maxOutputChars = 4000,
        public readonly array $sourceHints = [],
        public readonly ?string $systemInstruction = null,
    ) {}
}
