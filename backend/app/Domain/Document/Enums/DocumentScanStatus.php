<?php

namespace App\Domain\Document\Enums;

enum DocumentScanStatus: string
{
    case Pending = 'pending';
    case Scanning = 'scanning';
    case Clean = 'clean';
    case Infected = 'infected';
    case ScanFailed = 'scan_failed';
    case Skipped = 'skipped';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}