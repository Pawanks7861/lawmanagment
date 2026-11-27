<?php

namespace App\Domain\Client\Enums;

enum ConflictCheckStatus: string
{
    case PendingReview = 'pending_review';
    case PotentialConflict = 'potential_conflict';
    case Cleared = 'cleared';
    case ConflictConfirmed = 'conflict_confirmed';
    case Resolved = 'resolved';

    public static function fromStorage(string $value): self
    {
        if ($value === 'pending') {
            return self::PendingReview;
        }

        return self::from($value);
    }
}