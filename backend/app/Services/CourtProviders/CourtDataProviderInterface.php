<?php

namespace App\Services\CourtProviders;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\DTO\ProviderTestResult;

interface CourtDataProviderInterface
{
    public function key(): string;

    public function label(): string;

    /** @return 'manual'|'file_import'|'mock'|'authorized_external' */
    public function type(): string;

    /**
     * @return list<string>
     */
    public function capabilities(): array;

    public function testConnection(IntegrationConnection $connection): ProviderTestResult;

    /**
     * @return list<array<string, mixed>>
     */
    public function supportedCourts(IntegrationConnection $connection): array;

    /**
     * @param  array<string, mixed>  $criteria
     * @return list<array<string, mixed>>
     */
    public function searchCase(IntegrationConnection $connection, array $criteria): array;

    /**
     * @param  array<string, mixed>  $criteria
     */
    public function getCaseDetails(IntegrationConnection $connection, array $criteria): NormalizedCasePayload;

    /**
     * @param  array<string, mixed>  $criteria
     * @return array{status: ?string, stage: ?string, source_updated_at: ?string}
     */
    public function getCaseStatus(IntegrationConnection $connection, array $criteria): array;

    /**
     * @param  array<string, mixed>  $criteria
     * @return list<array<string, mixed>>
     */
    public function getHearingHistory(IntegrationConnection $connection, array $criteria): array;

    /**
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>|null
     */
    public function getUpcomingHearing(IntegrationConnection $connection, array $criteria): ?array;

    /**
     * @param  array<string, mixed>  $criteria
     * @return list<array<string, mixed>>
     */
    public function getOrders(IntegrationConnection $connection, array $criteria): array;

    /**
     * @param  array<string, mixed>  $criteria
     * @return list<array<string, mixed>>
     */
    public function getCauseList(IntegrationConnection $connection, array $criteria): array;

    /**
     * @return array<string, mixed>
     */
    public function getProviderCapabilities(): array;
}
