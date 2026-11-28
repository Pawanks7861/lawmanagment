<?php

namespace App\Services;

use App\Domain\Hearing\Enums\HearingPreparationStatus;
use App\Domain\Hearing\Enums\HearingStatus;
use App\Domain\Hearing\Services\HearingTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\FeeEntry;
use App\Models\Hearing;
use App\Models\HearingAssignment;
use App\Models\HearingHistory;
use App\Models\HearingOutcome;
use App\Models\MatterEvent;
use App\Models\MatterExpense;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HearingService
{
    public function __construct(private readonly HearingTransitionService $transitions) {}

    public function create(int $chamberId, array $data, int $userId): Hearing
    {
        return DB::transaction(function () use ($chamberId, $data, $userId) {
            $payload = $this->mapInputToAttributes($data);
            $payload['chamber_id'] = $chamberId;
            $payload['court_date_verified'] = (bool) ($data['court_date_verified'] ?? false);

            $hearing = Hearing::create($payload);
            $this->syncAssignments($hearing, $data);
            $this->recordHistory($hearing, 'created', null, $hearing->only([
                'scheduled_at', 'hearing_type', 'status', 'matter_id', 'court_id',
            ]), 'Hearing scheduled', $userId);

            return $hearing->fresh(['matter', 'court', 'courtCase', 'assignedAdvocate', 'supportingAdvocate', 'assignments.user']);
        });
    }

    public function update(Hearing $hearing, array $data, int $userId): Hearing
    {
        return DB::transaction(function () use ($hearing, $data, $userId) {
            $before = $hearing->only([
                'scheduled_at', 'hearing_type', 'status', 'matter_id', 'court_id',
                'bench', 'courtroom', 'item_number', 'preparation_status', 'listing_status',
                'assigned_advocate_id',
            ]);

            $context = TransitionContext::fromRequest($userId, 'hearing.update');

            if (isset($data['status'])) {
                $hearing = $this->transitions->transitionOutcome(
                    $hearing,
                    HearingStatus::from($data['status']),
                    $context
                );
                unset($data['status']);
            }

            if (isset($data['preparation_status'])) {
                $hearing = $this->transitions->transitionPreparation(
                    $hearing,
                    HearingPreparationStatus::from($data['preparation_status']),
                    $context
                );
                unset($data['preparation_status']);
            }

            $payload = $this->mapInputToAttributes($data, $hearing);
            if (array_key_exists('court_date_verified', $data)) {
                $payload['court_date_verified'] = (bool) $data['court_date_verified'];
            }

            $hearing->update($payload);
            $this->syncAssignments($hearing, $data);

            $after = $hearing->fresh()->only(array_keys($before));
            if ($before['scheduled_at'] != $after['scheduled_at']) {
                $this->invalidateReminderCaches(
                    $hearing,
                    $before['scheduled_at'] ?? null,
                    $before['assigned_advocate_id'] ?? $hearing->assigned_advocate_id
                );
                $this->recordHistory(
                    $hearing,
                    'rescheduled',
                    ['scheduled_at' => $before['scheduled_at']?->toIso8601String()],
                    ['scheduled_at' => $after['scheduled_at']?->toIso8601String()],
                    'Hearing rescheduled',
                    $userId
                );
            } else {
                $this->recordHistory($hearing, 'updated', $before, $after, 'Hearing updated', $userId);
            }

            return $hearing->fresh(['matter', 'court', 'courtCase', 'assignedAdvocate', 'supportingAdvocate', 'assignments.user', 'histories']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function complete(Hearing $hearing, array $data, int $userId): array
    {
        return DB::transaction(function () use ($hearing, $data, $userId) {
            $outcomePayload = [
                'chamber_id' => $hearing->chamber_id,
                'hearing_id' => $hearing->id,
                'outcome' => $data['outcome'] ?? null,
                'summary' => $data['outcome_summary'] ?? $data['summary'] ?? null,
                'next_hearing_date' => $data['next_hearing_date'] ?? null,
                'recorded_by' => $userId,
            ];

            $outcome = HearingOutcome::create($outcomePayload);

            $previousScheduledAt = $hearing->scheduled_at;
            $previousAdvocateId = $hearing->assigned_advocate_id;

            $hearing = $this->transitions->complete(
                $hearing,
                TransitionContext::fromRequest($userId, 'hearing.complete')
            );

            $this->invalidateReminderCaches($hearing, $previousScheduledAt, $previousAdvocateId);

            $this->recordHistory(
                $hearing,
                'completed',
                ['status' => 'scheduled'],
                ['status' => 'completed', 'outcome' => $outcome->outcome],
                'Hearing marked complete',
                $userId
            );

            MatterEvent::create([
                'chamber_id' => $hearing->chamber_id,
                'matter_id' => $hearing->matter_id,
                'event_type' => 'hearing_completed',
                'title' => 'Hearing completed',
                'description' => $outcome->summary ?? 'Outcome: '.($outcome->outcome ?? 'recorded'),
                'occurred_at' => now(),
                'created_by' => $userId,
                'metadata' => ['hearing_id' => $hearing->id, 'outcome_id' => $outcome->id],
            ]);

            $followUpTasks = collect();
            foreach ($data['follow_up_tasks'] ?? [] as $taskRow) {
                $followUpTasks->push(Task::create([
                    'chamber_id' => $hearing->chamber_id,
                    'matter_id' => $hearing->matter_id,
                    'hearing_id' => $hearing->id,
                    'title' => $taskRow['title'],
                    'description' => $taskRow['description'] ?? null,
                    'assigned_to' => $taskRow['assigned_to'] ?? $hearing->assigned_advocate_id,
                    'created_by' => $userId,
                    'status' => 'pending',
                    'due_date' => $taskRow['due_date'] ?? null,
                    'priority' => $taskRow['priority'] ?? 'normal',
                ]));
            }

            if (! empty($data['fee'])) {
                FeeEntry::create([
                    'chamber_id' => $hearing->chamber_id,
                    'matter_id' => $hearing->matter_id,
                    'hearing_id' => $hearing->id,
                    'description' => $data['fee']['description'] ?? 'Fees — post-hearing',
                    'amount' => $data['fee']['amount'],
                    'entry_date' => $data['fee']['entry_date'] ?? now()->toDateString(),
                    'recorded_by' => $userId,
                ]);
            }

            if (! empty($data['expense'])) {
                MatterExpense::create([
                    'chamber_id' => $hearing->chamber_id,
                    'matter_id' => $hearing->matter_id,
                    'description' => $data['expense']['description'] ?? 'Court expense',
                    'amount' => $data['expense']['amount'],
                    'expense_date' => $data['expense']['expense_date'] ?? now()->toDateString(),
                    'category' => $data['expense']['category'] ?? 'court',
                    'recorded_by' => $userId,
                ]);
            }

            $nextHearing = null;
            if (! empty($data['next_hearing_date'])) {
                $explicitVerify = (bool) ($data['confirm_next_hearing_date'] ?? false);
                if (! $explicitVerify) {
                    throw ValidationException::withMessages([
                        'next_hearing_date' => 'Next hearing date requires explicit confirmation (confirm_next_hearing_date). Court dates are never auto-confirmed without verification.',
                    ]);
                }

                $nextAt = Carbon::parse($data['next_hearing_date']);
                if (! empty($data['next_hearing_time'])) {
                    $parts = explode(':', $data['next_hearing_time']);
                    $nextAt = $nextAt->setTime((int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0));
                } elseif (! empty($data['next_approximate_time'])) {
                    $nextAt = $nextAt->setTime(9, 0);
                }

                $nextHearing = Hearing::create([
                    'chamber_id' => $hearing->chamber_id,
                    'matter_id' => $hearing->matter_id,
                    'court_case_id' => $hearing->court_case_id,
                    'court_id' => $hearing->court_id,
                    'scheduled_at' => $nextAt,
                    'hearing_time' => $data['next_hearing_time'] ?? null,
                    'approximate_time' => $data['next_approximate_time'] ?? null,
                    'hearing_type' => $data['next_hearing_type'] ?? $hearing->hearing_type,
                    'status' => 'scheduled',
                    'assigned_advocate_id' => $hearing->assigned_advocate_id,
                    'supporting_advocate_id' => $hearing->supporting_advocate_id,
                    'court_date_verified' => $explicitVerify,
                    'purpose' => $data['next_purpose'] ?? 'Adjourned / next listing',
                    'preparation_status' => 'not_started',
                ]);

                $this->recordHistory(
                    $nextHearing,
                    'created_from_completion',
                    null,
                    ['scheduled_at' => $nextHearing->scheduled_at?->toIso8601String(), 'prior_hearing_id' => $hearing->id],
                    'Follow-up hearing from completion workflow',
                    $userId
                );
            }

            return [
                'hearing' => $hearing->fresh(['outcomes', 'histories']),
                'outcome' => $outcome,
                'follow_up_tasks' => $followUpTasks,
                'next_hearing' => $nextHearing,
            ];
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function detectAdvocateConflicts(int $chamberId, ?int $advocateId, Carbon $scheduledAt, ?int $excludeHearingId = null): array
    {
        if (! $advocateId) {
            return [];
        }

        $dayStart = $scheduledAt->copy()->startOfDay();
        $dayEnd = $scheduledAt->copy()->endOfDay();

        $query = Hearing::forChamber($chamberId)
            ->where(function ($q) use ($advocateId) {
                $q->where('assigned_advocate_id', $advocateId)
                    ->orWhere('supporting_advocate_id', $advocateId)
                    ->orWhereHas('assignments', fn ($inner) => $inner->where('user_id', $advocateId));
            })
            ->whereBetween('scheduled_at', [$dayStart, $dayEnd])
            ->whereNotIn('status', ['cancelled', 'completed']);

        if ($excludeHearingId) {
            $query->where('id', '!=', $excludeHearingId);
        }

        $warnings = [];
        foreach ($query->with('matter:id,title,matter_number')->get() as $other) {
            if ($this->timesOverlap($scheduledAt, $other->scheduled_at)) {
                $warnings[] = [
                    'hearing_id' => $other->id,
                    'scheduled_at' => $other->scheduled_at?->toIso8601String(),
                    'matter' => $other->matter?->only(['id', 'title', 'matter_number']),
                    'message' => 'Overlapping hearing for the same advocate on this date/time.',
                ];
            }
        }

        return $warnings;
    }

    protected function timesOverlap(Carbon $a, ?Carbon $b): bool
    {
        if (! $b) {
            return true;
        }

        if ($a->isSameDay($b)) {
            if ($a->format('H:i') === '00:00' && $b->format('H:i') === '00:00') {
                return true;
            }

            return abs($a->diffInMinutes($b, false)) < 60;
        }

        return false;
    }

    protected function mapInputToAttributes(array $data, ?Hearing $existing = null): array
    {
        $mapped = Arr::only($data, [
            'matter_id', 'court_case_id', 'court_id', 'hearing_type', 'status', 'bench', 'courtroom',
            'item_number', 'purpose', 'assigned_advocate_id', 'supporting_advocate_id',
            'preparation_status', 'listing_status', 'remarks', 'notes', 'approximate_time', 'metadata',
        ]);

        if (! empty($data['title']) && empty($mapped['purpose'])) {
            $mapped['purpose'] = $data['title'];
        }

        if (isset($data['hearing_date'])) {
            $date = Carbon::parse($data['hearing_date']);
            if (! empty($data['hearing_time'])) {
                $parts = explode(':', $data['hearing_time']);
                $date = $date->setTime((int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0));
                $mapped['hearing_time'] = $data['hearing_time'];
            } elseif ($existing?->scheduled_at) {
                $date = $date->setTime(
                    (int) $existing->scheduled_at->format('H'),
                    (int) $existing->scheduled_at->format('i')
                );
            } else {
                $date = $date->setTime(9, 0);
            }
            $mapped['scheduled_at'] = $date;
        } elseif (isset($data['scheduled_at'])) {
            $mapped['scheduled_at'] = Carbon::parse($data['scheduled_at']);
        }

        if (isset($mapped['remarks']) && ! isset($mapped['notes'])) {
            $mapped['notes'] = $mapped['remarks'];
        }

        return array_filter($mapped, fn ($value) => $value !== null);
    }

    protected function syncAssignments(Hearing $hearing, array $data): void
    {
        if (! isset($data['assigned_advocate_id']) && ! isset($data['supporting_advocate_id'])) {
            return;
        }

        if ($hearing->assigned_advocate_id) {
            HearingAssignment::updateOrCreate(
                ['hearing_id' => $hearing->id, 'user_id' => $hearing->assigned_advocate_id],
                ['chamber_id' => $hearing->chamber_id, 'role' => 'lead']
            );
        }
        if ($hearing->supporting_advocate_id) {
            HearingAssignment::updateOrCreate(
                ['hearing_id' => $hearing->id, 'user_id' => $hearing->supporting_advocate_id],
                ['chamber_id' => $hearing->chamber_id, 'role' => 'support']
            );
        }
    }

    protected function recordHistory(
        Hearing $hearing,
        string $eventType,
        ?array $old,
        ?array $new,
        string $summary,
        int $userId
    ): void {
        HearingHistory::create([
            'chamber_id' => $hearing->chamber_id,
            'hearing_id' => $hearing->id,
            'event_type' => $eventType,
            'old_values' => $old,
            'new_values' => $new,
            'summary' => $summary,
            'changed_by' => $userId,
        ]);
    }

    protected function invalidateReminderCaches(Hearing $hearing, mixed $previousScheduledAt, mixed $advocateId): void
    {
        if (! $advocateId || ! $previousScheduledAt) {
            return;
        }

        $timestamp = $previousScheduledAt instanceof \Carbon\CarbonInterface
            ? $previousScheduledAt->timestamp
            : (is_string($previousScheduledAt) ? strtotime($previousScheduledAt) : null);

        if (! $timestamp) {
            return;
        }

        foreach ([
            'hearing-reminder:today',
            'hearing-reminder:tomorrow',
            'hearing-reminder:prep',
            'hearing-reminder:prep-not-ready',
        ] as $prefix) {
            \Illuminate\Support\Facades\Cache::forget(
                sprintf('%s:%d:%s:%s', $prefix, $hearing->id, $advocateId, $timestamp)
            );
        }
    }
}