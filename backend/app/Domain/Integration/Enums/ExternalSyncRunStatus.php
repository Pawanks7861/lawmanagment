<?php

namespace App\Domain\Integration\Enums;

enum ExternalSyncRunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case PartiallyFailed = 'partially_failed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public static function fromStorage(string $value): self
    {
        if ($value === 'pending') {
            return self::Queued;
        }

        return self::from($value);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}