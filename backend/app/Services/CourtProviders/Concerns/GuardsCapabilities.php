<?php

namespace App\Services\CourtProviders\Concerns;

use App\Services\CourtProviders\Exceptions\UnsupportedProviderOperationException;

trait GuardsCapabilities
{
    protected function requireCapability(string $operation): void
    {
        if (! in_array($operation, $this->capabilities(), true)) {
            throw new UnsupportedProviderOperationException($this->key(), $operation);
        }
    }
}
