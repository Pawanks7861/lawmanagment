<?php

namespace App\Services\CourtProviders;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\Concerns\GuardsCapabilities;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\DTO\ProviderTestResult;

class ManualCourtDataProvider implements CourtDataProviderInterface
{
    use GuardsCapabilities;

    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return 'Manual entry';
    }

    public function type(): string
    {
        return 'manual';
    }

    public function capabilities(): array
    {
        return ['manual_entry', 'test_connection'];
    }

    public function testConnection(IntegrationConnection $connection): ProviderTestResult
    {
        return ProviderTestResult::success('Manual provider is always available (no remote court API).', [
            'is_live_court' => false,
            'provenance' => 'manual',
        ]);
    }

    public function supportedCourts(IntegrationConnection $connection): array
    {
        return [['name' => 'Any court (manual)', 'jurisdiction' => 'chamber-local']];
    }

    public function searchCase(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('search_case');

        return [];
    }

    public function getCaseDetails(IntegrationConnection $connection, array $criteria): NormalizedCasePayload
    {
        $this->requireCapability('get_case_details');

        throw new \LogicException('unreachable');
    }

    public function getCaseStatus(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('get_case_status');

        return [];
    }

    public function getHearingHistory(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('get_hearing_history');

        return [];
    }

    public function getUpcomingHearing(IntegrationConnection $connection, array $criteria): ?array
    {
        $this->requireCapability('get_upcoming_hearing');

        return null;
    }

    public function getOrders(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('get_orders');

        return [];
    }

    public function getCauseList(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('get_cause_list');

        return [];
    }

    public function getProviderCapabilities(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'type' => $this->type(),
            'capabilities' => $this->capabilities(),
            'is_live_court' => false,
            'requires_credentials' => false,
            'notes' => 'Fallback for advocate/clerk entered court information. Not a live court feed.',
        ];
    }
}
