<?php

namespace App\Domain\Client\Services;

use App\Domain\Client\Enums\ConflictCheckStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\ConflictCheck;

class ConflictCheckTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'pending_review' => ['potential_conflict', 'cleared', 'conflict_confirmed', 'resolved'],
        'potential_conflict' => ['cleared', 'conflict_confirmed', 'resolved'],
        'conflict_confirmed' => ['resolved', 'cleared'],
        'cleared' => [],
        'resolved' => [],
    ];

    public function transition(ConflictCheck $check, ConflictCheckStatus $to, TransitionContext $context): ConflictCheck
    {
        $from = $this->current($check);

        if ($from === $to) {
            return $check;
        }

        AssertTransition::assert('conflict_check', $from->value, $to->value, self::MAP);

        $check->update([
            'status' => $to->value,
            'notes' => $context->reason ?? $check->notes,
            'checked_by' => $context->userId ?? $check->checked_by,
            'checked_at' => now(),
        ]);
        $this->recordStateTransition($check, 'status', $from->value, $to->value, $context);

        return $check->fresh();
    }

    public function current(ConflictCheck $check): ConflictCheckStatus
    {
        $raw = $check->status;

        if ($raw instanceof ConflictCheckStatus) {
            return $raw;
        }

        return ConflictCheckStatus::fromStorage((string) $raw);
    }
}