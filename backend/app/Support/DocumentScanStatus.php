<?php

namespace App\Support;

use App\Domain\Document\Enums\DocumentScanStatus as DocumentScanStatusEnum;

/**
 * @deprecated Prefer App\Domain\Document\Enums\DocumentScanStatus — kept for backward-compatible references.
 */
final class DocumentScanStatus
{
    public const PENDING = 'pending';

    public const SCANNING = 'scanning';

    public const CLEAN = 'clean';

    public const INFECTED = 'infected';

    public const SCAN_FAILED = 'scan_failed';

    public const SKIPPED = 'skipped';

    public const ALL = [
        self::PENDING,
        self::SCANNING,
        self::CLEAN,
        self::INFECTED,
        self::SCAN_FAILED,
        self::SKIPPED,
    ];

    public static function enum(string $value): DocumentScanStatusEnum
    {
        return DocumentScanStatusEnum::from($value);
    }
}