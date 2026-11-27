<?php

namespace App\Domain\Portal\Services;

use App\Domain\Portal\Enums\ClientUpdateStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\ClientUpdate;

class ClientUpdateTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'draft' => ['pending_review', 'published'],
        'pending_review' => ['approved', 'draft'],
        'approved' => ['published'],
        'published' => ['withdrawn'],
        'withdrawn' => [],
    ];

    public function publish(ClientUpdate $update, TransitionContext $context): ClientUpdate
    {
        $from = $this->current($update);

        if ($from === ClientUpdateStatus::Published) {
            return $update;
        }

        AssertTransition::assert('client_update', $from->value, ClientUpdateStatus::Published->value, self::MAP);

        $update->update([
            'status' => ClientUpdateStatus::Published->value,
            'visible_to_client' => true,
            'approved_at' => now(),
            'approved_by' => $context->userId,
        ]);

        $this->recordStateTransition($update, 'status', $from->value, ClientUpdateStatus::Published->value, $context);

        return $update->fresh();
    }

    public function current(ClientUpdate $update): ClientUpdateStatus
    {
        $raw = $update->status;

        if ($raw instanceof ClientUpdateStatus) {
            return $raw;
        }

        if ($raw === null) {
            return $update->visible_to_client
                ? ClientUpdateStatus::Published
                : ClientUpdateStatus::Draft;
        }

        return ClientUpdateStatus::from((string) $raw);
    }
}