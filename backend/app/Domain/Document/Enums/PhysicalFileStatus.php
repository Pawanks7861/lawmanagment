<?php

namespace App\Domain\Document\Enums;

enum PhysicalFileStatus: string
{
    case InOffice = 'in_office';
    case CheckedOut = 'checked_out';
    case Missing = 'missing';
    case Archived = 'archived';

    public static function fromStorage(string $value): self
    {
        if ($value === 'in_storage') {
            return self::InOffice;
        }

        return self::from($value);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}