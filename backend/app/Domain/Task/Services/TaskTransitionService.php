<?php

namespace App\Domain\Task\Services;

use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Domain\Task\Enums\TaskStatus;
use App\Models\Task;

class TaskTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'pending' => ['in_progress', 'blocked', 'completed', 'cancelled'],
        'in_progress' => ['blocked', 'completed', 'cancelled', 'pending'],
        'blocked' => ['in_progress', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function transition(Task $task, TaskStatus $to, TransitionContext $context): Task
    {
        $from = $this->current($task);

        if ($from === $to) {
            return $task;
        }

        AssertTransition::assert('task', $from->value, $to->value, self::MAP);

        $task->update(['status' => $to->value]);
        $this->recordStateTransition($task, 'status', $from->value, $to->value, $context);

        return $task->fresh();
    }

    public function current(Task $task): TaskStatus
    {
        $raw = $task->status;

        return $raw instanceof TaskStatus
            ? $raw
            : TaskStatus::from((string) $raw);
    }
}