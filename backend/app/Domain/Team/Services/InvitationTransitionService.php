<?php

namespace App\Domain\Team\Services;

use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Domain\Team\Enums\InvitationStatus;
use App\Models\UserInvitation;

class InvitationTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'pending' => ['accepted', 'revoked', 'expired'],
        'accepted' => [],
        'revoked' => [],
        'expired' => [],
    ];

    public function transition(UserInvitation $invitation, InvitationStatus $to, TransitionContext $context): UserInvitation
    {
        $from = $this->current($invitation);

        if ($from === $to) {
            return $invitation;
        }

        AssertTransition::assert('invitation', $from->value, $to->value, self::MAP);

        $attributes = ['status' => $to->value];
        if ($to === InvitationStatus::Accepted) {
            $attributes['accepted_at'] = $invitation->accepted_at ?? now();
        }

        $invitation->update($attributes);
        $this->recordStateTransition($invitation, 'status', $from->value, $to->value, $context);

        return $invitation->fresh();
    }

    public function markExpiredIfDue(UserInvitation $invitation, TransitionContext $context): UserInvitation
    {
        if ($this->current($invitation) !== InvitationStatus::Pending) {
            return $invitation;
        }

        if ($invitation->expires_at !== null && $invitation->expires_at->isPast()) {
            return $this->transition($invitation, InvitationStatus::Expired, $context);
        }

        return $invitation;
    }

    public function current(UserInvitation $invitation): InvitationStatus
    {
        $raw = $invitation->status;

        return $raw instanceof InvitationStatus
            ? $raw
            : InvitationStatus::from((string) $raw);
    }
}