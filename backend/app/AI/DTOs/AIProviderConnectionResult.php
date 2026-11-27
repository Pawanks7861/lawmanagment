<?php

namespace App\AI\DTOs;

final class AIProviderConnectionResult
{
    public function __construct(
        public readonly bool $connected,
        public readonly string $message,
        public readonly ?string $provider = null,
        public readonly ?string $model = null,
    ) {}
}
