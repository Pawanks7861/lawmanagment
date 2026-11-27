<?php

namespace App\Domain\Matter\Services;

use App\Domain\Matter\Enums\MatterStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\Matter;
use Illuminate\Validation\ValidationException;

class MatterTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'open' => ['on_hold', 'closed'],
        'on_hold' => ['open', 'closed'],
        'closed' => ['open'],
    ];

    public function transition(Matter $matter, MatterStatus $to, TransitionContext $context): Matter
    {
        $from = $this->current($matter);

        if ($from === $to) {
            return $matter;
        }

        if ($from === MatterStatus::Closed && $to === MatterStatus::Open) {
            $reason = trim((string) ($context->reason ?? ''));
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => ['A reason is required to reopen a closed matter.'],
                ]);
            }
        }

        AssertTransition::assert('matter', $from->value, $to->value, self::MAP);

        $matter->update(['status' => $to->value]);
        $this->recordStateTransition($matter, 'status', $from->value, $to->value, $context);

        return $matter->fresh();
    }

    public function current(Matter $matter): MatterStatus
    {
        $raw = $matter->status;

        return $raw instanceof MatterStatus
            ? $raw
            : MatterStatus::from((string) $raw);
    }
}