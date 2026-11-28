<?php

namespace App\AI\Providers;

use App\AI\Contracts\AIProviderInterface;
use App\AI\DTOs\AIGenerationRequest;
use App\AI\DTOs\AIGenerationResult;
use App\AI\DTOs\AIProviderConnectionResult;
use RuntimeException;

class DisabledAIProvider implements AIProviderInterface
{
    public function key(): string
    {
        return 'disabled';
    }

    public function testConnection(): AIProviderConnectionResult
    {
        return new AIProviderConnectionResult(
            false,
            'AI is disabled for this chamber. Existing Advocate Suite features remain available.',
            $this->key(),
        );
    }

    public function generate(AIGenerationRequest $request): AIGenerationResult
    {
        throw new RuntimeException('AI is disabled. Enable and configure an AI provider in Settings → AI Configuration.');
    }
}
