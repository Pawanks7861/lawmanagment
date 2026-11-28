<?php

namespace App\Services\CourtProviders\Exceptions;

use RuntimeException;

class UnsupportedProviderOperationException extends RuntimeException
{
    public function __construct(string $provider, string $operation)
    {
        parent::__construct("Provider [{$provider}] does not support operation [{$operation}].");
    }
}
