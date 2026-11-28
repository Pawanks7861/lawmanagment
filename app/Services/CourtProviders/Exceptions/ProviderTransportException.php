<?php

namespace App\Services\CourtProviders\Exceptions;

use RuntimeException;

class ProviderTransportException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $classification = 'transport',
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }
}
