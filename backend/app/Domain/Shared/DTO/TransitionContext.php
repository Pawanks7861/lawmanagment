<?php

namespace App\Domain\Shared\DTO;

final class TransitionContext
{
    public function __construct(
        public readonly ?int $userId = null,
        public readonly ?string $reason = null,
        public readonly ?string $source = null,
        public readonly array $metadata = [],
    ) {}

    public static function fromRequest(?int $userId, ?string $source = 'api'): self
    {
        return new self(userId: $userId, source: $source);
    }
}