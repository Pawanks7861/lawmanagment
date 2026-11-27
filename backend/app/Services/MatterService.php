<?php

namespace App\Services;

use App\Domain\Matter\Enums\MatterStatus;
use App\Domain\Matter\Services\MatterTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\Matter;
use App\Models\MatterAssignment;
use App\Models\MatterEvent;
use App\Models\MatterParty;
use App\Models\Party;
use Illuminate\Support\Facades\DB;

class MatterService
{
    public function __construct(private readonly MatterTransitionService $matterTransitions) {}

    public function generateMatterNumber(int $chamberId): string
    {
        $year = now()->format('Y');
        $prefix = "MAT-{$year}-";

        $last = Matter::withoutGlobalScopes()
            ->where('chamber_id', $chamberId)
            ->where('matter_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('matter_number');

        $sequence = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function create(int $chamberId, array $data, int $userId): Matter
    {
        return DB::transaction(function () use ($chamberId, $data, $userId) {
            $parties = $data['parties'] ?? [];
            $assignments = $data['assignments'] ?? [];
            unset($data['parties'], $data['assignments']);

            $data['chamber_id'] = $chamberId;
            $data['matter_number'] = $data['matter_number'] ?? $this->generateMatterNumber($chamberId);

            $matter = Matter::create($data);

            foreach ($parties as $partyPayload) {
                $partyId = $partyPayload['party_id'] ?? null;
                if (! $partyId && ! empty($partyPayload['name'])) {
                    $party = Party::create([
                        'chamber_id' => $chamberId,
                        'name' => $partyPayload['name'],
                        'party_type' => $partyPayload['party_type'] ?? null,
                        'mobile' => $partyPayload['mobile'] ?? null,
                    ]);
                    $partyId = $party->id;
                }

                if ($partyId) {
                    MatterParty::create([
                        'chamber_id' => $chamberId,
                        'matter_id' => $matter->id,
                        'party_id' => $partyId,
                        'side' => $partyPayload['side'] ?? null,
                    ]);
                }
            }

            foreach ($assignments as $assignment) {
                MatterAssignment::create([
                    'chamber_id' => $chamberId,
                    'matter_id' => $matter->id,
                    'user_id' => $assignment['user_id'],
                    'role' => $assignment['role'] ?? null,
                    'assigned_at' => now(),
                ]);
            }

            $this->recordEvent($matter, 'matter_created', 'Matter opened', 'Matter record created.', $userId);

            return $matter->load(['client', 'category', 'assignments.user', 'matterParties.party']);
        });
    }

    public function update(Matter $matter, array $data, int $userId, ?string $statusReason = null): Matter
    {
        if (isset($data['status'])) {
            $matter = $this->matterTransitions->transition(
                $matter,
                MatterStatus::from($data['status']),
                new TransitionContext(userId: $userId, reason: $statusReason, source: 'matter.update')
            );
            unset($data['status']);
        }

        if ($data !== []) {
            $matter->update($data);
        }

        $this->recordEvent($matter, 'matter_updated', 'Matter updated', 'Matter details were updated.', $userId);

        return $matter->fresh(['client', 'category', 'assignments.user', 'matterParties.party', 'notes.user', 'courtCases.court', 'events.creator']);
    }

    public function recordEvent(Matter $matter, string $type, string $title, ?string $description, ?int $userId, array $metadata = []): MatterEvent
    {
        return MatterEvent::create([
            'chamber_id' => $matter->chamber_id,
            'matter_id' => $matter->id,
            'event_type' => $type,
            'title' => $title,
            'description' => $description,
            'occurred_at' => now(),
            'created_by' => $userId,
            'metadata' => $metadata,
        ]);
    }
}