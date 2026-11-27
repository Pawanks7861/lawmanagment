<?php

namespace App\AI\DTOs;

final class AIGenerationResult
{
    /**
     * @param  array<string, mixed>|null  $structured
     * @param  list<array<string, mixed>>  $sources
     * @param  array{input_tokens?: int, output_tokens?: int}|null  $usage
     */
    public function __construct(
        public readonly string $text,
        public readonly ?array $structured = null,
        public readonly array $sources = [],
        public readonly ?array $usage = null,
        public readonly string $provider = 'unknown',
        public readonly ?string $model = null,
        public readonly bool $isMock = false,
        public readonly array $warnings = [],
    ) {}
}
