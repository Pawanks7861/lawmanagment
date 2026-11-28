<?php

namespace App\Domain\Deadline\Services;

use App\Domain\Deadline\Enums\DeadlineVerificationStatus;
use App\Domain\Deadline\Enums\LegalDeadlineStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\LegalDeadline;

class LegalDeadlineTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const STATUS_MAP = [
        'pending' => ['met', 'missed', 'cancelled'],
        'met' => [],
        'missed' => [],
        'cancelled' => [],
    ];

    /** @var array<string, list<string>> */
    private const VERIFICATION_MAP = [
        'unverified' => ['verified', 'disputed'],
        'verified' => ['disputed'],
        'disputed' => ['verified'],
    ];

    public function transitionStatus(LegalDeadline $deadline, LegalDeadlineStatus $to, TransitionContext $context): LegalDeadline
    {
        $from = $this->currentStatus($deadline);
        AssertTransition::assert('legal_deadline_status', $from->value, $to->value, self::STATUS_MAP);

        $deadline->update(['status' => $to->value]);
        $this->recordStateTransition($deadline, 'status', $from->value, $to->value, $context);

        return $deadline->fresh();
    }

    public function transitionVerification(
        LegalDeadline $deadline,
        DeadlineVerificationStatus $to,
        TransitionContext $context,
    ): LegalDeadline {
        $from = $this->currentVerification($deadline);
        AssertTransition::assert('deadline_verification', $from->value, $to->value, self::VERIFICATION_MAP);

        $deadline->update(['verification_status' => $to->value]);
        $this->recordStateTransition($deadline, 'verification_status', $from->value, $to->value, $context);

        return $deadline->fresh();
    }

    private function currentStatus(LegalDeadline $deadline): LegalDeadlineStatus
    {
        $raw = $deadline->status;

        return $raw instanceof LegalDeadlineStatus
            ? $raw
            : LegalDeadlineStatus::from((string) ($raw ?? 'pending'));
    }

    private function currentVerification(LegalDeadline $deadline): DeadlineVerificationStatus
    {
        $raw = $deadline->verification_status;

        return $raw instanceof DeadlineVerificationStatus
            ? $raw
            : DeadlineVerificationStatus::from((string) ($raw ?? 'unverified'));
    }
}