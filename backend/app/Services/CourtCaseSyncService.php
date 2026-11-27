<?php

namespace App\Services;

use App\Models\CourtCase;
use App\Models\CourtCaseExternalLink;
use App\Models\CourtOrder;
use App\Models\CourtSyncProposal;
use App\Models\ExternalSourceRecord;
use App\Models\ExternalSyncRun;
use App\Models\Hearing;
use App\Models\IntegrationConnection;
use App\Notifications\CourtUpdateReviewRequired;
use App\Services\CourtProviders\CourtDataProviderRegistry;
use App\Services\CourtProviders\DTO\NormalizedCasePayload;
use App\Services\CourtProviders\Exceptions\ProviderConfigurationException;
use App\Services\CourtProviders\Exceptions\ProviderTransportException;
use App\Services\CourtProviders\Exceptions\UnsupportedProviderOperationException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CourtCaseSyncService
{
    public function __construct(
        private readonly CourtDataProviderRegistry $registry,
        private readonly CourtSyncProposalApplier $applier,
    ) {}

    /**
     * @return array{run: ExternalSyncRun, proposals: list<CourtSyncProposal>, payload: array<string, mixed>|null}
     */
    public function sync(CourtCase $case, CourtCaseExternalLink $link, int $userId, string $trigger = 'manual'): array
    {
        $connection = $link->connection;
        if (! $connection instanceof IntegrationConnection) {
            throw ValidationException::withMessages(['link' => 'Integration connection missing.']);
        }

        if ($connection->provider === 'manual' || $connection->provider === 'file_import') {
            throw ValidationException::withMessages([
                'provider' => 'This provider does not perform remote case synchronization. Use manual entry or cause-list import.',
            ]);
        }

        if ($connection->statusEnum()->value !== 'connected') {
            throw ValidationException::withMessages([
                'provider' => 'Provider is not connected. Test the connection successfully before syncing.',
            ]);
        }

        $lockKey = sprintf('court-sync:%d:%d', $case->id, $connection->id);
        $lock = Cache::lock($lockKey, 120);
        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'sync' => 'A synchronization for this case is already in progress.',
            ]);
        }

        try {
            return $this->runSync($case, $link, $connection, $userId, $trigger);
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * @return array{run: ExternalSyncRun, proposals: list<CourtSyncProposal>, payload: array<string, mixed>|null}
     */
    private function runSync(
        CourtCase $case,
        CourtCaseExternalLink $link,
        IntegrationConnection $connection,
        int $userId,
        string $trigger,
    ): array {
        $run = ExternalSyncRun::create([
            'chamber_id' => $case->chamber_id,
            'integration_connection_id' => $connection->id,
            'court_case_id' => $case->id,
            'trigger' => $trigger,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $provider = $this->registry->get($connection->provider);
            $payload = $provider->getCaseDetails($connection, [
                'external_id' => $link->external_id,
                'cnr_number' => $link->cnr_number,
                'case_number' => $link->external_case_number,
            ]);

            ExternalSourceRecord::updateOrCreate(
                [
                    'integration_connection_id' => $connection->id,
                    'external_id' => $payload->externalId,
                    'record_type' => 'court_case',
                ],
                [
                    'chamber_id' => $case->chamber_id,
                    'local_type' => CourtCase::class,
                    'local_id' => $case->id,
                    'payload' => $this->redactPayload($payload->toArray()),
                    'synced_at' => now(),
                ]
            );

            $proposals = $this->diffAndStoreProposals($case, $link, $connection, $run, $payload);

            $link->update([
                'last_synced_at' => now(),
                'source_updated_at' => $payload->sourceUpdatedAt
                    ? Carbon::parse($payload->sourceUpdatedAt)
                    : null,
            ]);
            $connection->update([
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            $run->update([
                'status' => 'succeeded',
                'finished_at' => now(),
                'summary' => [
                    'changes_detected' => count($proposals),
                    'is_test_data' => $payload->isTestData,
                    'provenance' => $payload->provenance,
                    'fields' => array_map(fn (CourtSyncProposal $p) => $p->field_key, $proposals),
                ],
            ]);

            if ($proposals !== []) {
                $this->notifyReviewers($case, $proposals);
            }

            return [
                'run' => $run->fresh(),
                'proposals' => $proposals,
                'payload' => $payload->toArray(),
            ];
        } catch (UnsupportedProviderOperationException|ProviderConfigurationException|ProviderTransportException|\Throwable $e) {
            $classification = $e instanceof ProviderTransportException ? $e->classification : 'error';
            $run->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_message' => $e->getMessage(),
                'summary' => ['classification' => $classification],
            ]);
            $connection->update(['last_error' => $e->getMessage()]);

            throw $e;
        }
    }

    /**
     * @return list<CourtSyncProposal>
     */
    private function diffAndStoreProposals(
        CourtCase $case,
        CourtCaseExternalLink $link,
        IntegrationConnection $connection,
        ExternalSyncRun $run,
        NormalizedCasePayload $payload,
    ): array {
        $proposals = [];
        $retrievedAt = now();
        $sourceAt = $payload->sourceUpdatedAt ? Carbon::parse($payload->sourceUpdatedAt) : null;
        $sourceName = $connection->name.' ('.$connection->provider.')';

        $comparisons = [
            'title' => ['category' => 'case', 'existing' => $case->title, 'proposed' => $payload->title],
            'status' => ['category' => 'case', 'existing' => $case->status, 'proposed' => $payload->status],
            'stage' => [
                'category' => 'case',
                'existing' => data_get($link->link_metadata, 'stage'),
                'proposed' => $payload->stage,
            ],
            'courtroom' => [
                'category' => 'listing',
                'existing' => optional($case->hearings()->where('status', 'scheduled')->orderBy('scheduled_at')->first())->courtroom,
                'proposed' => $payload->courtroom,
            ],
            'bench' => [
                'category' => 'listing',
                'existing' => optional($case->hearings()->where('status', 'scheduled')->orderBy('scheduled_at')->first())->bench,
                'proposed' => $payload->bench,
            ],
            'next_hearing_at' => [
                'category' => 'hearing',
                'existing' => optional(
                    $case->hearings()->where('status', 'scheduled')->orderBy('scheduled_at')->first()
                )?->scheduled_at?->toIso8601String(),
                'proposed' => $payload->nextHearingAt,
            ],
        ];

        foreach ($comparisons as $field => $row) {
            $existing = $this->normalizeComparable($row['existing']);
            $proposed = $this->normalizeComparable($row['proposed']);
            if ($proposed === null || $proposed === '') {
                continue; // never clear local data from missing provider fields
            }
            if ($existing === $proposed) {
                continue;
            }

            $proposals[] = CourtSyncProposal::create([
                'chamber_id' => $case->chamber_id,
                'court_case_id' => $case->id,
                'external_sync_run_id' => $run->id,
                'integration_connection_id' => $connection->id,
                'field_key' => $field,
                'category' => $row['category'],
                'existing_value' => is_scalar($row['existing'] ?? null) || $row['existing'] === null
                    ? (string) ($row['existing'] ?? '')
                    : json_encode($row['existing']),
                'proposed_value' => is_scalar($row['proposed'] ?? null) || $row['proposed'] === null
                    ? (string) ($row['proposed'] ?? '')
                    : json_encode($row['proposed']),
                'existing_payload' => ['value' => $row['existing']],
                'proposed_payload' => ['value' => $row['proposed']],
                'status' => 'pending',
                'verification_status' => $payload->isTestData ? 'test_data' : 'unverified',
                'source_name' => $sourceName,
                'retrieved_at' => $retrievedAt,
                'source_record_at' => $sourceAt,
            ]);
        }

        foreach ($payload->orders as $order) {
            $extOrderId = (string) ($order['external_order_id'] ?? '');
            if ($extOrderId === '') {
                continue;
            }
            $exists = ExternalSourceRecord::query()
                ->where('integration_connection_id', $connection->id)
                ->where('external_id', $extOrderId)
                ->where('record_type', 'court_order')
                ->exists();
            if ($exists) {
                continue;
            }

            $proposals[] = CourtSyncProposal::create([
                'chamber_id' => $case->chamber_id,
                'court_case_id' => $case->id,
                'external_sync_run_id' => $run->id,
                'integration_connection_id' => $connection->id,
                'field_key' => 'new_order:'.$extOrderId,
                'category' => 'order',
                'existing_value' => null,
                'proposed_value' => (string) ($order['title'] ?? $extOrderId),
                'existing_payload' => null,
                'proposed_payload' => $order,
                'status' => 'pending',
                'verification_status' => $payload->isTestData ? 'test_data' : 'unverified',
                'source_name' => $sourceName,
                'retrieved_at' => $retrievedAt,
                'source_record_at' => isset($order['order_date']) ? Carbon::parse($order['order_date']) : $sourceAt,
            ]);
        }

        return $proposals;
    }

    /**
     * @param  list<CourtSyncProposal>  $proposals
     */
    private function notifyReviewers(CourtCase $case, array $proposals): void
    {
        $case->loadMissing('matter.assignments.user', 'matter');
        $users = collect();
        if ($case->matter) {
            foreach ($case->matter->assignments ?? [] as $assignment) {
                if ($assignment->user) {
                    $users->push($assignment->user);
                }
            }
        }

        $users = $users->unique('id');
        foreach ($users as $user) {
            $prefs = $user->notification_preferences ?? [];
            if (array_key_exists('court_update_alerts', $prefs) && ! $prefs['court_update_alerts']) {
                continue;
            }
            $user->notify(new CourtUpdateReviewRequired($case, $proposals));
        }
    }

    private function normalizeComparable(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTimeImmutable::createFromInterface($value))->utc()->toIso8601String();
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            try {
                return Carbon::parse($value)->utc()->toIso8601String();
            } catch (\Throwable) {
                return trim($value);
            }
        }

        return is_scalar($value) ? trim((string) $value) : json_encode($value);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function redactPayload(array $payload): array
    {
        unset($payload['raw']);

        return $payload;
    }
}
