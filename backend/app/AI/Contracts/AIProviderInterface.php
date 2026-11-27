<?php

namespace App\AI\Contracts;

use App\AI\DTOs\AIGenerationRequest;
use App\AI\DTOs\AIGenerationResult;
use App\AI\DTOs\AIProviderConnectionResult;

interface AIProviderInterface
{
    public function key(): string;

    public function testConnection(): AIProviderConnectionResult;

    public function generate(AIGenerationRequest $request): AIGenerationResult;
}
