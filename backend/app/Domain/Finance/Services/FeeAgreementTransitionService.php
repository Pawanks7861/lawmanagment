<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Enums\FeeAgreementStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\FeeAgreement;

class FeeAgreementTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'draft' => ['active', 'terminated'],
        'active' => ['completed', 'terminated'],
        'completed' => [],
        'terminated' => [],
    ];

    public function transition(FeeAgreement $agreement, FeeAgreementStatus $to, TransitionContext $context): FeeAgreement
    {
        $from = $this->current($agreement);

        if ($from === $to) {
            return $agreement;
        }

        AssertTransition::assert('fee_agreement', $from->value, $to->value, self::MAP);

        $agreement->update(['status' => $to->value]);
        $this->recordStateTransition($agreement, 'status', $from->value, $to->value, $context);

        return $agreement->fresh();
    }

    public function current(FeeAgreement $agreement): FeeAgreementStatus
    {
        $raw = $agreement->status;

        return $raw instanceof FeeAgreementStatus
            ? $raw
            : FeeAgreementStatus::from((string) $raw);
    }
}