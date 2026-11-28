<?php

namespace App\AI\Services;

use App\Models\AiGenerationRequest;
use App\Models\Hearing;
use App\Models\Task;
use App\Models\User;
use App\Services\HearingPreparationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AIHearingPreparationService
{
    public function __construct(
        private readonly AIOrchestrator $orchestrator,
        private readonly HearingPreparationService $prep,
    ) {}

    public function generateCaseBrief(User $user, Hearing $hearing, ?string $idempotencyKey = null): AiGenerationRequest
    {
        if (! Gate::forUser($user)->allows('view', $hearing)) {
            abort(403);
        }

        $hearing->load(['matter.client', 'courtCase', 'court', 'outcomes', 'preparationItems']);
        $previous = Hearing::query()
            ->where('matter_id', $hearing->matter_id)
            ->where('id', '!=', $hearing->id)
            ->where('scheduled_at', '<', $hearing->scheduled_at)
            ->orderByDesc('scheduled_at')
            ->with('outcomes')
            ->first();

        $facts = [
            'matter' => $hearing->matter?->only(['id', 'title', 'matter_number']),
            'client' => $hearing->matter?->client?->only(['id', 'name']),
            'court_case' => $hearing->courtCase?->only(['id', 'case_number', 'title', 'cnr_number']),
            'court' => $hearing->court?->only(['id', 'name']),
            'hearing' => $hearing->only(['id', 'scheduled_at', 'purpose', 'status', 'preparation_status']),
            'previous_hearing' => $previous?->only(['id', 'scheduled_at', 'status']),
            'previous_outcome' => $previous?->outcomes?->last()?->only(['outcome', 'summary']),
            'checklist_pending' => $hearing->preparationItems->where('status', '!=', 'completed')->pluck('title'),
        ];

        $sources = [[
            'source_id' => 'hearing:'.$hearing->id,
            'label' => 'Hearing record #'.$hearing->id,
            'extract' => json_encode($facts),
            'verified' => true,
        ]];

        $messages = [[
            'role' => 'user',
            'content' => "Draft an internal hearing case brief for advocate review from system records only.\n"
                ."Do not invent proceedings. Link suggestions to the provided records.\n\n"
                .json_encode($facts),
        ]];

        return $this->orchestrator->run(
            user: $user,
            feature: 'hearing_prep',
            messages: $messages,
            sourceHints: $sources,
            subject: $hearing,
            matterId: $hearing->matter_id,
            idempotencyKey: $idempotencyKey,
        );
    }

    /**
     * @param  array<string, mixed>  $suggestion
     */
    public function confirmSuggestedTask(User $user, Hearing $hearing, array $suggestion): Task
    {
        if (! Gate::forUser($user)->allows('update', $hearing)) {
            abort(403);
        }
        if (! $user->can('tasks.create') && ! $user->hasRole(['chamber_owner', 'advocate', 'clerk'])) {
            abort(403, 'Not permitted to create tasks.');
        }

        $title = trim((string) ($suggestion['title'] ?? ''));
        if ($title === '') {
            throw ValidationException::withMessages(['title' => 'Suggested task title is required.']);
        }

        return Task::create([
            'chamber_id' => $hearing->chamber_id,
            'matter_id' => $hearing->matter_id,
            'hearing_id' => $hearing->id,
            'title' => $title,
            'description' => ($suggestion['description'] ?? null)
                ."\n\n[AI suggestion — advocate confirmed]\nSource: ".($suggestion['source_extract'] ?? 'n/a'),
            'assigned_to' => $suggestion['assigned_to'] ?? $hearing->assigned_advocate_id,
            'created_by' => $user->id,
            'status' => 'pending',
            'due_date' => $suggestion['due_date'] ?? null,
            'priority' => $suggestion['priority'] ?? 'normal',
        ]);
    }

    public function suggestChecklistItems(User $user, Hearing $hearing): AiGenerationRequest
    {
        if (! Gate::forUser($user)->allows('view', $hearing)) {
            abort(403);
        }

        $progress = $this->prep->progress($hearing->load('preparationItems'));
        $messages = [[
            'role' => 'user',
            'content' => 'Suggest optional hearing preparation checklist items for advocate review. '
                .'Do not mark anything Ready. Do not invent statutory deadlines as verified. '
                .'Current progress: '.json_encode($progress).'. Existing items: '
                .$hearing->preparationItems->pluck('title')->implode('; '),
        ]];

        return $this->orchestrator->run(
            user: $user,
            feature: 'hearing_prep',
            messages: $messages,
            sourceHints: [[
                'source_id' => 'hearing:'.$hearing->id.':checklist',
                'label' => 'Existing checklist',
                'extract' => $hearing->preparationItems->pluck('title')->implode(', '),
                'verified' => true,
            ]],
            subject: $hearing,
            matterId: $hearing->matter_id,
        );
    }
}
