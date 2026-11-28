<?php

namespace App\Services\CourtProviders;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\Concerns\GuardsCapabilities;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\DTO\ProviderTestResult;

/**
 * Marks the chamber connection as the authorized file-import channel.
 * Actual CSV import remains CauseListImportService (import_key semantics unchanged).
 */
class FileImportCourtDataProvider implements CourtDataProviderInterface
{
    use GuardsCapabilities;

    public function key(): string
    {
        return 'file_import';
    }

    public function label(): string
    {
        return 'Authorized file import';
    }

    public function type(): string
    {
        return 'file_import';
    }

    public function capabilities(): array
    {
        return ['test_connection', 'cause_list_file_import'];
    }

    public function testConnection(IntegrationConnection $connection): ProviderTestResult
    {
        return ProviderTestResult::success('File import channel ready. Use Cause Lists → Import CSV (preview then confirm).', [
            'is_live_court' => false,
            'reuse' => 'CauseListImportService',
            'provenance' => 'imported',
        ]);
    }

    public function supportedCourts(IntegrationConnection $connection): array
    {
        return [['name' => 'Courts present in imported files', 'jurisdiction' => 'file']];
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
            'notes' => 'Reuses existing cause-list CSV import. Does not scrape courts.',
        ];
    }
}
