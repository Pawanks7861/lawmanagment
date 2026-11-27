<?php

namespace App\Services\CourtProviders;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\Concerns\GuardsCapabilities;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\DTO\ProviderTestResult;
use App\Services\CourtProviders\Exceptions\ProviderConfigurationException;
use App\Services\CourtProviders\Exceptions\ProviderTransportException;
use Illuminate\Support\Facades\Http;

/**
 * Configurable HTTPS adapter skeleton.
 * Does not invent undocumented government endpoints.
 * Live connectivity requires allowlisted host + credentials + contractual permission.
 */
class AuthorizedExternalCourtDataProvider implements CourtDataProviderInterface
{
    use GuardsCapabilities;

    public function key(): string
    {
        return 'authorized_external';
    }

    public function label(): string
    {
        return 'Authorized external provider';
    }

    public function type(): string
    {
        return 'authorized_external';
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
        try {
            $base = $this->validatedBaseUrl($connection);
        } catch (ProviderConfigurationException $e) {
            return ProviderTestResult::failure($e->getMessage(), ['pending_configuration' => true]);
        }

        $healthPath = (string) data_get($connection->settings, 'health_path', '/health');
        $url = rtrim($base, '/').'/'.ltrim($healthPath, '/');

        try {
            $response = Http::timeout(config('court_providers.http_timeout_seconds', 15))
                ->withHeaders($this->authHeaders($connection))
                ->acceptJson()
                ->get($url);
        } catch (\Throwable $e) {
            throw new ProviderTransportException('External provider unreachable: '.$e->getMessage(), 'transport');
        }

        if ($response->status() === 429) {
            throw new ProviderTransportException('External provider quota/rate limit exceeded.', 'quota', 3600);
        }

        if (! $response->successful()) {
            return ProviderTestResult::failure(
                'External provider returned HTTP '.$response->status(),
                ['pending_configuration' => false]
            );
        }

        return ProviderTestResult::success('Authorized external provider responded successfully.', [
            'is_live_court' => true,
            'host' => parse_url($base, PHP_URL_HOST),
        ]);
    }

    public function supportedCourts(IntegrationConnection $connection): array
    {
        $this->assertConfigured($connection);
        $path = (string) data_get($connection->settings, 'courts_path', '/courts');
        $payload = $this->getJson($connection, $path);

        return is_array($payload['data'] ?? null) ? $payload['data'] : [];
    }

    public function searchCase(IntegrationConnection $connection, array $criteria): array
    {
        $this->requireCapability('search_case');
        $this->assertConfigured($connection);
        $path = (string) data_get($connection->settings, 'search_path', '/cases/search');
        $payload = $this->getJson($connection, $path, $criteria);

        return is_array($payload['data'] ?? null) ? $payload['data'] : [];
    }

    public function getCaseDetails(IntegrationConnection $connection, array $criteria): NormalizedCasePayload
    {
        $this->requireCapability('get_case_details');
        $this->assertConfigured($connection);
        $path = (string) data_get($connection->settings, 'case_path', '/cases/{external_id}');
        $externalId = (string) ($criteria['external_id'] ?? '');
        $resolved = str_replace('{external_id}', rawurlencode($externalId), $path);
        $payload = $this->getJson($connection, $resolved);
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        return new NormalizedCasePayload(
            externalId: (string) ($data['external_id'] ?? $externalId),
            caseNumber: $data['case_number'] ?? null,
            cnrNumber: $data['cnr_number'] ?? null,
            title: $data['title'] ?? null,
            status: $data['status'] ?? null,
            stage: $data['stage'] ?? null,
            courtName: $data['court_name'] ?? null,
            bench: $data['bench'] ?? null,
            courtroom: $data['courtroom'] ?? null,
            judge: $data['judge'] ?? null,
            nextHearingAt: $data['next_hearing_at'] ?? null,
            hearings: is_array($data['hearings'] ?? null) ? $data['hearings'] : [],
            orders: is_array($data['orders'] ?? null) ? $data['orders'] : [],
            parties: is_array($data['parties'] ?? null) ? $data['parties'] : [],
            sourceUpdatedAt: $data['source_updated_at'] ?? null,
            isTestData: false,
            provenance: 'verified_provider',
            raw: $data,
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
        $this->assertConfigured($connection);
        $path = (string) data_get($connection->settings, 'cause_list_path', '/cause-lists');
        $payload = $this->getJson($connection, $path, $criteria);

        return is_array($payload['data'] ?? null) ? $payload['data'] : [];
    }

    public function getProviderCapabilities(): array
    {
        $hosts = config('court_providers.external_allowed_hosts', []);

        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'type' => $this->type(),
            'capabilities' => $this->capabilities(),
            'is_live_court' => true,
            'requires_credentials' => true,
            'pending_configuration' => $hosts === [],
            'allowed_hosts' => $hosts,
            'notes' => 'Requires contractual authorization, HTTPS allowlist (COURT_PROVIDER_ALLOWED_HOSTS), and credentials. Paths come from connection settings — no undocumented government URLs are hardcoded.',
        ];
    }

    private function assertConfigured(IntegrationConnection $connection): void
    {
        $this->validatedBaseUrl($connection);
        $token = data_get($connection->credentials, 'api_token')
            ?? data_get($connection->credentials, 'api_key');
        if (! filled($token)) {
            throw new ProviderConfigurationException('API credentials are not configured for this connection.');
        }
    }

    private function validatedBaseUrl(IntegrationConnection $connection): string
    {
        $base = (string) data_get($connection->settings, 'base_url', '');
        if ($base === '') {
            throw new ProviderConfigurationException('base_url is not configured. Live connectivity pending configuration.');
        }

        $parts = parse_url($base);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            throw new ProviderConfigurationException('Provider base_url must be HTTPS with a valid host.');
        }

        $allowed = array_map('strtolower', config('court_providers.external_allowed_hosts', []));
        if ($allowed === []) {
            throw new ProviderConfigurationException('No COURT_PROVIDER_ALLOWED_HOSTS configured. Refusing outbound calls (SSRF protection).');
        }

        $ok = false;
        foreach ($allowed as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                $ok = true;
                break;
            }
        }

        if (! $ok) {
            throw new ProviderConfigurationException("Host [{$host}] is not in the provider allowlist.");
        }

        return $base;
    }

    /** @return array<string, string> */
    private function authHeaders(IntegrationConnection $connection): array
    {
        $token = (string) (data_get($connection->credentials, 'api_token')
            ?? data_get($connection->credentials, 'api_key')
            ?? '');

        $headers = ['User-Agent' => 'AdvocateSuite/Phase6A'];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $headers;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function getJson(IntegrationConnection $connection, string $path, array $query = []): array
    {
        $base = $this->validatedBaseUrl($connection);
        $url = rtrim($base, '/').'/'.ltrim($path, '/');

        $response = Http::timeout(config('court_providers.http_timeout_seconds', 15))
            ->withHeaders($this->authHeaders($connection))
            ->acceptJson()
            ->get($url, $query);

        if ($response->status() === 429) {
            throw new ProviderTransportException('External provider quota/rate limit exceeded.', 'quota', 3600);
        }

        if (! $response->successful()) {
            throw new ProviderTransportException('External provider HTTP '.$response->status(), 'http_error');
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
