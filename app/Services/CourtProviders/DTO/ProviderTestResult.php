<?php

namespace App\Services\CourtProviders\DTO;

class ProviderTestResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $message,
        public readonly ?array $meta = null,
    ) {}

    public static function success(string $message = 'Connection successful.', ?array $meta = null): self
    {
        return new self(true, $message, $meta);
    }

    public static function failure(string $message, ?array $meta = null): self
    {
        return new self(false, $message, $meta);
    }
}
