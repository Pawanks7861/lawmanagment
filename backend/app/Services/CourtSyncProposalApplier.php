<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CourtCase;
use App\Models\CourtOrder;
use App\Models\CourtSyncProposal;
use App\Models\ExternalSourceRecord;
use App\Models\Hearing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourtSyncProposalApplier
{
    public function __construct(private readonly HearingService $hearings) {}

    public function accept(CourtSyncProposal $proposal, int $userId, ?string $note = null): CourtSyncProposal
    {
        if ($proposal->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Only pending proposals can be accepted.']);
        }

        return DB::transaction(function () use ($proposal, $userId, $note) {
            $case = CourtCase::query()->with('matter')->findOrFail($proposal->court_case_id);

            match (true) {
                $proposal->field_key === 'next_hearing_at' => $this->applyHearingDate($case, $proposal, $userId),
                $proposal->field_key === 'title' => $case->update(['title' => $proposal->proposed_value]),
                $proposal->field_key === 'status' => $case->update(['status' => $proposal->proposed_value]),
                $proposal->field_key === 'courtroom', $proposal->field_key === 'bench' => $this->applyListingField($case, $proposal),
                $proposal->field_key === 'stage' => $this->storeStageOnLink($case, $proposal),
                str_starts_with($proposal->field_key, 'new_order:') => $this->applyNewOrder($case, $proposal),
                default => throw ValidationException::withMessages([
                    'field_key' => 'This proposal type cannot be auto-applied.',
                ]),
            };

            $proposal->update([
                'status' => 'accepted',
                'verification_note' => $note,
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
            ]);

            AuditLog::create([
                'chamber_id' => $proposal->chamber_id,
                'user_id' => $userId,
                'event' => 'court_sync.proposal.accepted',
                'auditable_type' => CourtSyncProposal::class,
                'auditable_id' => $proposal->id,
                'old_values' => ['existing' => $proposal->existing_value],
                'new_values' => ['proposed' => $proposal->proposed_value, 'field' => $proposal->field_key],
                'ip_address' => request()?->ip(),
            ]);

            return $proposal->fresh();
        });
    }

    public function reject(CourtSyncProposal $proposal, int $userId, ?string $note = null): CourtSyncProposal
    {
        if ($proposal->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Only pending proposals can be rejected.']);
        }

        $proposal->update([
            'status' => 'rejected',
            'verification_note' => $note,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ]);

        AuditLog::create([
            'chamber_id' => $proposal->chamber_id,
            'user_id' => $userId,
            'event' => 'court_sync.proposal.rejected',
            'auditable_type' => CourtSyncProposal::class,
            'auditable_id' => $proposal->id,
            'old_values' => ['existing' => $proposal->existing_value],
            'new_values' => ['rejected' => $proposal->proposed_value, 'field' => $proposal->field_key],
            'ip_address' => request()?->ip(),
        ]);

        return $proposal->fresh();
    }

    private function applyHearingDate(CourtCase $case, CourtSyncProposal $proposal, int $userId): void
    {
        $proposed = $proposal->proposed_value;
        if (! $proposed) {
            return;
        }

        $upcoming = $case->hearings()
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->first();

        if ($upcoming instanceof Hearing) {
            // Domain service preserves history + invalidates reminder caches.
            $this->hearings->update($upcoming, [
                'scheduled_at' => $proposed,
                'court_date_verified' => false,
            ], $userId);
        } else {
            $this->hearings->create($case->chamber_id, [
                'matter_id' => $case->matter_id,
                'court_case_id' => $case->id,
                'title' => 'Hearing (from court sync)',
                'status' => 'scheduled',
                'scheduled_at' => $proposed,
                'court_date_verified' => false,
            ], $userId);
        }
    }

    private function applyListingField(CourtCase $case, CourtSyncProposal $proposal): void
    {
        $upcoming = $case->hearings()
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->first();
        if (! $upcoming) {
            return;
        }
        $upcoming->update([$proposal->field_key => $proposal->proposed_value]);
    }

    private function storeStageOnLink(CourtCase $case, CourtSyncProposal $proposal): void
    {
        $link = $case->externalLinks()->where('integration_connection_id', $proposal->integration_connection_id)->first();
        if (! $link) {
            return;
        }
        $meta = $link->link_metadata ?? [];
        $meta['stage'] = $proposal->proposed_value;
        $link->update(['link_metadata' => $meta]);
    }

    private function applyNewOrder(CourtCase $case, CourtSyncProposal $proposal): void
    {
        $order = $proposal->proposed_payload ?? [];
        $extId = (string) ($order['external_order_id'] ?? str_replace('new_order:', '', $proposal->field_key));

        $duplicate = ExternalSourceRecord::query()
            ->where('integration_connection_id', $proposal->integration_connection_id)
            ->where('external_id', $extId)
            ->where('record_type', 'court_order')
            ->exists();
        if ($duplicate) {
            return;
        }

        $summary = (string) ($order['title'] ?? 'Court order');
        $summary .= ' [Discovered via court sync — metadata only'
            .(empty($order['document_url']) ? ']' : '; source ref: '.$order['document_url'].']');

        $created = CourtOrder::create([
            'chamber_id' => $case->chamber_id,
            'matter_id' => $case->matter_id,
            'court_case_id' => $case->id,
            'summary' => $summary,
            'order_date' => $order['order_date'] ?? null,
        ]);

        ExternalSourceRecord::create([
            'chamber_id' => $case->chamber_id,
            'integration_connection_id' => $proposal->integration_connection_id,
            'external_id' => $extId,
            'record_type' => 'court_order',
            'local_type' => CourtOrder::class,
            'local_id' => $created->id,
            'payload' => [
                'metadata_only' => true,
                'order' => $order,
                'note' => 'PDF not downloaded unless provider contractually supports it.',
            ],
            'synced_at' => now(),
        ]);
    }
}
