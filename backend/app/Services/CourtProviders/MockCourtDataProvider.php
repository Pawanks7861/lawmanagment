<?php

namespace App\Services\CourtProviders;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\Concerns\GuardsCapabilities;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\DTO\ProviderTestResult;
use App\Services\CourtProviders\Exceptions\ProviderTransportException;
use Carbon\Carbon;

/**
 * Fictional court fixtures for development and automated tests.
 * Never present as live / Government of India data.
 */
class MockCourtDataProvider implements CourtDataProviderInterface
{
    use GuardsCapabilities;

    public function key(): string
    {
        return 'mock';
    }

    public function label(): string
    {
        return 'Mock court API (test data)';
    }

    public function type(): string
    {
        return 'mock';
    }

    public function capabilities(): array
    {
        return [
            'test_connection',
            'search_case',
            'get_case_details',
            'get_case_status',
            'get_hearing_history',
            'get_upcoming_hearing',
            'get_orders',
            'get_cause_list',
            'supported_courts',
        ];
    }

    public function testConnection(IntegrationConnection $connection): ProviderTestResult
    {
        if (! config('court_providers.mock_enabled', true)) {
            return ProviderTestResult::failure('Mock provider is disabled in this environment.');
        }

        $mode = data_get($connection->settings, 'simulate', 'ok');
        if ($mode === 'fail') {
            return ProviderTestResult::failure('Simulated provider failure.', ['classification' => 'provider_error']);
        }
        if ($mode === 'timeout') {
            throw new ProviderTransportException('Simulated provider timeout.', 'timeout');
        }
        if ($mode === 'quota') {
            throw new ProviderTransportException('Simulated quota exceeded.', 'quota', 3600);
        }

        return ProviderTestResult::success('Mock provider reachable (fictional data only).', [
            'is_live_court' => false,
            'is_test_data' => true,
        ]);
    }

    public function supportedCourts(IntegrationConnection $connection): array
    {
        return [
            ['name' => 'Mock District Court — Sample Nagar', 'state' => 'Test State', 'district' => 'Sample'],
            ['name' => 'Mock High Court — Demo Bench', 'state' => 'Test State', 'district' => null],
        ];
    }

    public function searchCase(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('search_case');
        $this->assertEnabled();

        $cnr = strtoupper(trim((string) ($criteria['cnr_number'] ?? '')));
        $caseNumber = trim((string) ($criteria['case_number'] ?? ''));

        $matches = [];
        foreach ($this->fixtureCatalog() as $row) {
            $score = 0;
            if ($cnr !== '' && strcasecmp($row['cnr_number'], $cnr) === 0) {
                $score += 80;
            }
            if ($caseNumber !== '' && strcasecmp($row['case_number'], $caseNumber) === 0) {
                $score += 60;
            }
            if ($score === 0 && $caseNumber !== '' && str_contains(strtolower($row['title']), strtolower($caseNumber))) {
                $score += 20;
            }
            if ($score > 0) {
                $matches[] = array_merge($row, [
                    'match_confidence' => $score >= 80 ? 'high' : ($score >= 60 ? 'medium' : 'low'),
                    'match_rationale' => $score >= 80 ? 'CNR exact' : ($score >= 60 ? 'Case number exact' : 'Title similarity only'),
                    'is_test_data' => true,
                ]);
            }
        }

        // Ambiguous title-only search returns multiple low-confidence rows.
        if ($matches === [] && ($criteria['force_ambiguous'] ?? false)) {
            return array_map(fn ($r) => array_merge($r, [
                'match_confidence' => 'low',
                'match_rationale' => 'Ambiguous title search — confirmation required',
                'is_test_data' => true,
            ]), array_slice($this->fixtureCatalog(), 0, 2));
        }

        return $matches;
    }

    public function getCaseDetails(IntegrationConnection $connection, array $criteria): NormalizedCasePayload
    {
        $this->requireCapability('get_case_details');
        $this->assertEnabled();

        $fixture = $this->resolveFixture($criteria);
        $next = Carbon::now(config('app.timezone'))->addDays((int) ($fixture['next_hearing_offset_days'] ?? 7))->setTime(11, 0);

        return new NormalizedCasePayload(
            externalId: $fixture['external_id'],
            caseNumber: $fixture['case_number'],
            cnrNumber: $fixture['cnr_number'],
            title: $fixture['title'],
            status: $fixture['status'],
            stage: $fixture['stage'],
            courtName: $fixture['court_name'],
            bench: $fixture['bench'],
            courtroom: $fixture['courtroom'],
            judge: $fixture['judge'],
            nextHearingAt: $next->toIso8601String(),
            hearings: [
                [
                    'scheduled_at' => $next->copy()->subDays(30)->toIso8601String(),
                    'hearing_type' => 'Arguments',
                    'outcome' => 'Adjourned',
                ],
                [
                    'scheduled_at' => $next->toIso8601String(),
                    'hearing_type' => 'Further arguments',
                    'outcome' => null,
                ],
            ],
            orders: [
                [
                    'external_order_id' => $fixture['external_id'].'-ORD-1',
                    'order_date' => $next->copy()->subDays(31)->toDateString(),
                    'title' => 'Mock interim order (test data)',
                    'order_type' => 'interim',
                    'document_url' => null,
                ],
            ],
            parties: $fixture['parties'],
            sourceUpdatedAt: now()->toIso8601String(),
            isTestData: true,
            provenance: 'test_data',
            raw: $fixture,
        );
    }

    public function getCaseStatus(IntegrationConnection $connection, array $criteria): array
    {
        $details = $this->getCaseDetails($connection, $criteria);

        return [
            'status' => $details->status,
            'stage' => $details->stage,
            'source_updated_at' => $details->sourceUpdatedAt,
        ];
    }

    public function getHearingHistory(IntegrationConnection $connection, array $criteria): array
    {
        return $this->getCaseDetails($connection, $criteria)->hearings;
    }

    public function getUpcomingHearing(IntegrationConnection $connection, array $criteria): ?array
    {
        $details = $this->getCaseDetails($connection, $criteria);
        if (! $details->nextHearingAt) {
            return null;
        }

        return [
            'scheduled_at' => $details->nextHearingAt,
            'courtroom' => $details->courtroom,
            'bench' => $details->bench,
            'judge' => $details->judge,
        ];
    }

    public function getOrders(IntegrationConnection $connection, array $criteria): array
    {
        return $this->getCaseDetails($connection, $criteria)->orders;
    }

    public function getCauseList(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('get_cause_list');
        $details = $this->getCaseDetails($connection, $criteria);
        $date = $criteria['list_date'] ?? now(config('app.timezone'))->toDateString();

        return [[
            'list_date' => $date,
            'court_name' => $details->courtName,
            'item_number' => '12',
            'case_number' => $details->caseNumber,
            'cnr_number' => $details->cnrNumber,
            'is_test_data' => true,
        ]];
    }

    public function getProviderCapabilities(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'type' => $this->type(),
            'capabilities' => $this->capabilities(),
            'is_live_court' => false,
            'is_test_data' => true,
            'requires_credentials' => false,
            'notes' => 'Fictional fixtures for QA. Must never be labelled as live court data.',
        ];
    }

    private function assertEnabled(): void
    {
        if (! config('court_providers.mock_enabled', true)) {
            throw new ProviderTransportException('Mock provider disabled.', 'disabled');
        }
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     */
    private function resolveFixture(array $criteria): array
    {
        $externalId = (string) ($criteria['external_id'] ?? '');
        foreach ($this->fixtureCatalog() as $row) {
            if ($externalId !== '' && $row['external_id'] === $externalId) {
                return $row;
            }
            if (! empty($criteria['cnr_number']) && strcasecmp($row['cnr_number'], (string) $criteria['cnr_number']) === 0) {
                return $row;
            }
            if (! empty($criteria['case_number']) && strcasecmp($row['case_number'], (string) $criteria['case_number']) === 0) {
                return $row;
            }
        }

        throw new ProviderTransportException('Mock case not found.', 'not_found');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fixtureCatalog(): array
    {
        return [
            [
                'external_id' => 'MOCK-CS-148-2026',
                'case_number' => 'CS/148/2026',
                'cnr_number' => 'MOCK01234567890123',
                'title' => 'Sample Petitioner v. Sample Respondent (TEST)',
                'status' => 'pending',
                'stage' => 'Arguments',
                'court_name' => 'Mock District Court — Sample Nagar',
                'bench' => 'Court No. 3',
                'courtroom' => '5',
                'judge' => 'Hon\'ble Mock Judge',
                'next_hearing_offset_days' => 10,
                'parties' => [
                    ['name' => 'Sample Petitioner', 'side' => 'petitioner'],
                    ['name' => 'Sample Respondent', 'side' => 'respondent'],
                ],
            ],
            [
                'external_id' => 'MOCK-CR-77-2025',
                'case_number' => 'CR/77/2025',
                'cnr_number' => 'MOCK09876543210987',
                'title' => 'Demo Accused Matter (TEST)',
                'status' => 'pending',
                'stage' => 'Evidence',
                'court_name' => 'Mock District Court — Sample Nagar',
                'bench' => 'Court No. 1',
                'courtroom' => '2',
                'judge' => 'Hon\'ble Mock Magistrate',
                'next_hearing_offset_days' => 5,
                'parties' => [
                    ['name' => 'State', 'side' => 'complainant'],
                    ['name' => 'Demo Accused', 'side' => 'accused'],
                ],
            ],
        ];
    }
}
