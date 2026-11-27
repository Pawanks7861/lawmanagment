<?php

namespace App\Domain\Hearing\Enums;

enum HearingListingStatus: string
{
    case Unlisted = 'unlisted';
    case Listed = 'listed';
    case Verified = 'verified';

    public static function fromNullable(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::Unlisted;
        }

        return self::from($value);
    }
}