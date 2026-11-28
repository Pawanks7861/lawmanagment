<?php

namespace App\Domain\Integration\Services;

use App\Domain\Integration\Enums\ExternalSyncRunStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\ExternalSyncRun;

class ExternalSyncRunTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'queued' => ['running', 'cancelled'],
        'running' => ['succeeded', 'partially_failed', 'failed', 'cancelled'],
        'succeeded' => [],
        'partially_failed' => ['queued'],
        'failed' => ['queued'],
        'cancelled' => [],
    ];

    public function transition(ExternalSyncRun $run, ExternalSyncRunStatus $to, TransitionContext $context): ExternalSyncRun
    {
        $from = $this->current($run);

        if ($from === $to) {
            return $run;
        }

        AssertTransition::assert('external_sync_run', $from->value, $to->value, self::MAP);

        $attributes = ['status' => $to->value];
        if ($to === ExternalSyncRunStatus::Running && $run->started_at === null) {
            $attributes['started_at'] = now();
        }
        if (in_array($to, [ExternalSyncRunStatus::Succeeded, ExternalSyncRunStatus::PartiallyFailed, ExternalSyncRunStatus::Failed, ExternalSyncRunStatus::Cancelled], true)) {
            $attributes['finished_at'] = now();
        }

        $run->update($attributes);
        $this->recordStateTransition($run, 'status', $from->value, $to->value, $context);

        return $run->fresh();
    }

    public function markQueued(ExternalSyncRun $run, TransitionContext $context): ExternalSyncRun
    {
        return $this->transition($run, ExternalSyncRunStatus::Queued, $context);
    }

    public function markRunning(ExternalSyncRun $run, TransitionContext $context): ExternalSyncRun
    {
        return $this->transition($run, ExternalSyncRunStatus::Running, $context);
    }

    public function markSucceeded(ExternalSyncRun $run, TransitionContext $context): ExternalSyncRun
    {
        return $this->transition($run, ExternalSyncRunStatus::Succeeded, $context);
    }

    public function markFailed(ExternalSyncRun $run, TransitionContext $context): ExternalSyncRun
    {
        return $this->transition($run, ExternalSyncRunStatus::Failed, $context);
    }

    public function current(ExternalSyncRun $run): ExternalSyncRunStatus
    {
        $raw = $run->status;

        if ($raw instanceof ExternalSyncRunStatus) {
            return $raw;
        }

        return ExternalSyncRunStatus::fromStorage((string) $raw);
    }
}