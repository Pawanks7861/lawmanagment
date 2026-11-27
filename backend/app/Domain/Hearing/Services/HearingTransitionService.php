<?php

namespace App\Domain\Hearing\Services;

use App\Domain\Hearing\Enums\HearingPreparationStatus;
use App\Domain\Hearing\Enums\HearingStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\Hearing;

class HearingTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const OUTCOME_MAP = [
        'scheduled' => ['completed', 'adjourned', 'cancelled'],
        'adjourned' => ['scheduled'],
        'completed' => [],
        'cancelled' => [],
    ];

    /** @var array<string, list<string>> */
    private const PREP_MAP = [
        'not_started' => ['in_progress'],
        'in_progress' => ['ready', 'not_started'],
        'ready' => ['in_progress', 'not_started'],
    ];

    public function transitionOutcome(Hearing $hearing, HearingStatus $to, TransitionContext $context): Hearing
    {
        $from = $this->currentOutcome($hearing);
        AssertTransition::assert('hearing_status', $from->value, $to->value, self::OUTCOME_MAP);

        $hearing->update(['status' => $to->value]);
        $this->recordStateTransition($hearing, 'status', $from->value, $to->value, $context);

        return $hearing->fresh();
    }

    public function transitionPreparation(Hearing $hearing, HearingPreparationStatus $to, TransitionContext $context): Hearing
    {
        $rawPrep = $hearing->preparation_status;
        $prepValue = $rawPrep instanceof HearingPreparationStatus
            ? $rawPrep->value
            : (is_string($rawPrep) ? $rawPrep : null);
        $from = HearingPreparationStatus::fromNullable($prepValue);
        AssertTransition::assert('hearing_preparation', $from->value, $to->value, self::PREP_MAP);

        $hearing->update(['preparation_status' => $to->value]);
        $this->recordStateTransition($hearing, 'preparation_status', $from->value, $to->value, $context);

        return $hearing->fresh();
    }

    public function complete(Hearing $hearing, TransitionContext $context): Hearing
    {
        return $this->transitionOutcome($hearing, HearingStatus::Completed, $context);
    }

    public function currentOutcome(Hearing $hearing): HearingStatus
    {
        $raw = $hearing->status;

        return $raw instanceof HearingStatus
            ? $raw
            : HearingStatus::from((string) $raw);
    }
}