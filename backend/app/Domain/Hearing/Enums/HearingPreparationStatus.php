<?php

namespace App\Domain\Hearing\Enums;

enum HearingPreparationStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Ready = 'ready';

    public static function fromNullable(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::NotStarted;
        }

        return self::from($value);
    }
}