<?php

namespace App\Domain\Shared\Contracts;

interface TransitionMap
{
    public function canTransitionTo(self $target): bool;

    /**
     * @return list<string>
     */
    public static function allowedTransitionsFrom(self $current): array;

    public static function assertCanTransition(self $from, self $to, string $entity): void;
}