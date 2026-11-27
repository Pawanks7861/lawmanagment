<?php

namespace App\Domain\Shared\Support;

use App\Domain\Shared\Exceptions\InvalidStateTransitionException;

final class AssertTransition
{
    /**
     * @param  array<string, list<string>>  $map
     */
    public static function assert(string $entity, string $from, string $to, array $map): void
    {
        if ($from === $to) {
            return;
        }

        $allowed = $map[$from] ?? [];
        if (in_array($to, $allowed, true)) {
            return;
        }

        throw new InvalidStateTransitionException(
            current: $from,
            target: $to,
            entity: $entity,
            allowedNext: $allowed,
        );
    }
}