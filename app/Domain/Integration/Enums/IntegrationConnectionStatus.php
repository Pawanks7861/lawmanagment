<?php

namespace App\Domain\Integration\Enums;

enum IntegrationConnectionStatus: string
{
    case NotConfigured = 'not_configured';
    case Connected = 'connected';
    case Error = 'error';
    case Disabled = 'disabled';

    public static function fromStorage(string $value): self
    {
        if ($value === 'inactive') {
            return self::NotConfigured;
        }

        return self::from($value);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}