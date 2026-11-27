<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Enums\UserAccountStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\User;

class UserAccountStatusService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'active' => ['inactive', 'suspended'],
        'inactive' => ['active'],
        'suspended' => ['active'],
    ];

    public function assertCanAuthenticate(User $user): void
    {
        $status = $this->current($user);
        if (! $status->canAuthenticate()) {
            throw new \App\Domain\Shared\Exceptions\InvalidStateTransitionException(
                current: $status->value,
                target: UserAccountStatus::Active->value,
                entity: 'user_account',
                allowedNext: [],
                message: 'This account cannot sign in in its current state.',
            );
        }
    }

    public function current(User $user): UserAccountStatus
    {
        $raw = $user->status ?? UserAccountStatus::Active->value;

        return $raw instanceof UserAccountStatus
            ? $raw
            : UserAccountStatus::from((string) $raw);
    }

    public function transition(User $user, UserAccountStatus $to, TransitionContext $context): User
    {
        $from = $this->current($user);
        AssertTransition::assert('user_account', $from->value, $to->value, self::MAP);

        $user->update(['status' => $to->value]);
        $this->recordStateTransition($user, 'status', $from->value, $to->value, $context);

        return $user->fresh();
    }
}