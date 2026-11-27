<?php

namespace App\Domain\Integration\Services;

use App\Domain\Integration\Enums\IntegrationConnectionStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\IntegrationConnection;
use Illuminate\Validation\ValidationException;

class IntegrationConnectionTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'not_configured' => ['disabled', 'error'],
        'connected' => ['error', 'disabled'],
        'error' => ['not_configured', 'disabled'],
        'disabled' => ['not_configured'],
    ];

    /** @var array<string, list<string>> */
    private const CONNECT_MAP = [
        'not_configured' => ['connected', 'error'],
        'error' => ['connected', 'error'],
    ];

    public function transition(
        IntegrationConnection $connection,
        IntegrationConnectionStatus $to,
        TransitionContext $context,
    ): IntegrationConnection {
        if ($to === IntegrationConnectionStatus::Connected) {
            throw ValidationException::withMessages([
                'status' => ['Use test connection before marking as connected.'],
            ]);
        }

        return $this->applyTransition($connection, $to, $context, self::MAP);
    }

    public function connectAfterSuccessfulTest(
        IntegrationConnection $connection,
        TransitionContext $context,
    ): IntegrationConnection {
        $from = $this->current($connection);

        if (! $this->testConnection($connection)) {
            $to = IntegrationConnectionStatus::Error;
            AssertTransition::assert('integration_connection', $from->value, $to->value, self::CONNECT_MAP);

            return $this->persist($connection, $from, $to, $context);
        }

        $to = IntegrationConnectionStatus::Connected;
        AssertTransition::assert('integration_connection', $from->value, $to->value, self::CONNECT_MAP);

        return $this->persist($connection, $from, $to, $context);
    }

    public function testConnection(IntegrationConnection $connection): bool
    {
        /** @var \App\Services\CourtProviders\CourtDataProviderRegistry $registry */
        $registry = app(\App\Services\CourtProviders\CourtDataProviderRegistry::class);

        try {
            $result = $registry->get($connection->provider)->testConnection($connection);

            return $result->ok;
        } catch (\Throwable) {
            return false;
        }
    }

    public function current(IntegrationConnection $connection): IntegrationConnectionStatus
    {
        $raw = $connection->status;

        if ($raw instanceof IntegrationConnectionStatus) {
            return $raw;
        }

        return IntegrationConnectionStatus::fromStorage((string) $raw);
    }

    private function applyTransition(
        IntegrationConnection $connection,
        IntegrationConnectionStatus $to,
        TransitionContext $context,
        array $map,
    ): IntegrationConnection {
        $from = $this->current($connection);

        if ($from === $to) {
            return $connection;
        }

        AssertTransition::assert('integration_connection', $from->value, $to->value, $map);

        return $this->persist($connection, $from, $to, $context);
    }

    private function persist(
        IntegrationConnection $connection,
        IntegrationConnectionStatus $from,
        IntegrationConnectionStatus $to,
        TransitionContext $context,
    ): IntegrationConnection {
        $connection->update(['status' => $to->value]);
        $this->recordStateTransition($connection, 'status', $from->value, $to->value, $context);

        return $connection->fresh();
    }
}