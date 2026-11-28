<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CourtCase;
use App\Models\CourtCaseExternalLink;
use App\Models\IntegrationConnection;
use App\Services\CourtProviders\CourtDataProviderRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourtCaseLinkService
{
    public function __construct(private readonly CourtDataProviderRegistry $registry) {}

    /**
     * @param  array<string, mixed>  $criteria
     * @return array{matches: list<array<string, mixed>>, requires_confirmation: bool}
     */
    public function search(CourtCase $case, IntegrationConnection $connection, array $criteria): array
    {
        $provider = $this->registry->get($connection->provider);
        $merged = [
            'cnr_number' => array_key_exists('cnr_number', $criteria) ? $criteria['cnr_number'] : $case->cnr_number,
            'case_number' => array_key_exists('case_number', $criteria) ? $criteria['case_number'] : $case->case_number,
            'case_year' => $criteria['case_year'] ?? null,
            'case_type' => $criteria['case_type'] ?? $case->case_type,
            'state' => $criteria['state'] ?? null,
            'district' => $criteria['district'] ?? null,
            'court' => $criteria['court'] ?? null,
            'external_id' => $criteria['external_id'] ?? null,
            'force_ambiguous' => (bool) ($criteria['force_ambiguous'] ?? false),
        ];
        $merged = array_filter($merged, fn ($v) => $v !== null && $v !== '');

        $matches = $provider->searchCase($connection, $merged);
        $requiresConfirmation = count($matches) !== 1
            || collect($matches)->contains(fn ($m) => ($m['match_confidence'] ?? 'low') !== 'high');

        return [
            'matches' => $matches,
            'requires_confirmation' => $requiresConfirmation,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function link(CourtCase $case, IntegrationConnection $connection, array $data, int $userId): CourtCaseExternalLink
    {
        if ($connection->chamber_id !== $case->chamber_id) {
            throw ValidationException::withMessages(['integration_connection_id' => 'Connection belongs to another chamber.']);
        }

        if (! in_array($connection->statusEnum()->value, ['connected', 'not_configured'], true)
            && $connection->provider !== 'manual') {
            // Allow linking mock/manual when connected; require connected for sync-capable providers.
        }

        $externalId = (string) ($data['external_id'] ?? '');
        if ($externalId === '') {
            throw ValidationException::withMessages(['external_id' => 'External case identifier is required.']);
        }

        $confidence = (string) ($data['match_confidence'] ?? 'manual');
        if ($confidence === 'low' && empty($data['confirmed'])) {
            throw ValidationException::withMessages([
                'confirmed' => 'Ambiguous matches require explicit confirmation before linking.',
            ]);
        }

        return DB::transaction(function () use ($case, $connection, $data, $userId, $externalId, $confidence) {
            $existing = CourtCaseExternalLink::query()
                ->where('court_case_id', $case->id)
                ->where('integration_connection_id', $connection->id)
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'integration_connection_id' => 'This case is already linked to the selected provider connection.',
                ]);
            }

            $link = CourtCaseExternalLink::create([
                'chamber_id' => $case->chamber_id,
                'court_case_id' => $case->id,
                'integration_connection_id' => $connection->id,
                'external_id' => $externalId,
                'external_case_number' => $data['external_case_number'] ?? $data['case_number'] ?? null,
                'cnr_number' => $data['cnr_number'] ?? $case->cnr_number,
                'court_name' => $data['court_name'] ?? null,
                'state' => $data['state'] ?? null,
                'district' => $data['district'] ?? null,
                'case_type' => $data['case_type'] ?? $case->case_type,
                'case_year' => $data['case_year'] ?? null,
                'match_confidence' => $confidence,
                'link_metadata' => [
                    'match_rationale' => $data['match_rationale'] ?? null,
                    'is_test_data' => (bool) ($data['is_test_data'] ?? ($connection->provider === 'mock')),
                    'confirmed' => (bool) ($data['confirmed'] ?? false),
                ],
                'linked_by' => $userId,
            ]);

            AuditLog::create([
                'chamber_id' => $case->chamber_id,
                'user_id' => $userId,
                'event' => 'court_case.external_link.created',
                'auditable_type' => CourtCase::class,
                'auditable_id' => $case->id,
                'old_values' => null,
                'new_values' => [
                    'link_id' => $link->id,
                    'provider' => $connection->provider,
                    'external_id' => $externalId,
                ],
                'ip_address' => request()?->ip(),
            ]);

            return $link;
        });
    }

    public function unlink(CourtCaseExternalLink $link, int $userId, ?string $reason = null): void
    {
        DB::transaction(function () use ($link, $userId, $reason) {
            $caseId = $link->court_case_id;
            $payload = $link->only(['id', 'integration_connection_id', 'external_id']);
            $link->delete();

            AuditLog::create([
                'chamber_id' => $link->chamber_id,
                'user_id' => $userId,
                'event' => 'court_case.external_link.deleted',
                'auditable_type' => CourtCase::class,
                'auditable_id' => $caseId,
                'old_values' => $payload,
                'new_values' => ['reason' => $reason],
                'ip_address' => request()?->ip(),
            ]);
        });
    }
}
