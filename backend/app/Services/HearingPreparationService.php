<?php

namespace App\Services;

use App\Domain\Hearing\Enums\HearingPreparationStatus;
use App\Domain\Hearing\Services\HearingTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\HearingPreparationDocument;
use App\Models\HearingPreparationItem;
use App\Models\HearingPreparationTemplate;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HearingPreparationService
{
    public function __construct(
        private readonly HearingTransitionService $transitions,
        private readonly HearingService $hearings,
    ) {}

    /**
     * @return array{required_total: int, required_completed: int, optional_pending: int, overdue_tasks: int, percent: int, can_confirm_ready: bool}
     */
    public function progress(Hearing $hearing): array
    {
        $items = $hearing->preparationItems()->get();
        $required = $items->where('is_required', true);
        $requiredCompleted = $required->where('status', 'completed')->count();
        $requiredTotal = $required->count();
        $optionalPending = $items->where('is_required', false)->where('status', '!=', 'completed')->count();

        $overdueTasks = Task::query()
            ->where('hearing_id', $hearing->id)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        $canConfirm = $requiredTotal > 0 && $requiredCompleted === $requiredTotal;

        $percent = $requiredTotal === 0
            ? ($items->isEmpty() ? 0 : (int) round(100 * $items->where('status', 'completed')->count() / max(1, $items->count())))
            : (int) round(100 * $requiredCompleted / max(1, $requiredTotal));

        return [
            'required_total' => $requiredTotal,
            'required_completed' => $requiredCompleted,
            'optional_pending' => $optionalPending,
            'overdue_tasks' => $overdueTasks,
            'percent' => $percent,
            'can_confirm_ready' => $canConfirm,
            'note' => 'Progress is not a legal readiness certification. Ready requires authorized confirmation after required checklist items are complete.',
        ];
    }

    public function ensureDefaultTemplate(int $chamberId): HearingPreparationTemplate
    {
        $existing = HearingPreparationTemplate::query()
            ->where('chamber_id', $chamberId)
            ->where('is_default', true)
            ->first();
        if ($existing) {
            return $existing->load('items');
        }

        return DB::transaction(function () use ($chamberId) {
            $template = HearingPreparationTemplate::create([
                'chamber_id' => $chamberId,
                'name' => 'Standard hearing preparation',
                'matter_category' => null,
                'description' => 'Default checklist — not legally sufficient for every case type.',
                'is_active' => true,
                'is_default' => true,
            ]);

            $defaults = [
                'Previous court order reviewed',
                'Case documents reviewed',
                'Required evidence available',
                'Draft submissions prepared',
                'Pending applications checked',
                'Client instructions obtained',
                'Assigned advocate confirmed',
                'Physical case file ready',
            ];

            foreach ($defaults as $i => $title) {
                $template->items()->create([
                    'title' => $title,
                    'is_required' => true,
                    'sort_order' => $i + 1,
                ]);
            }

            return $template->load('items');
        });
    }

    public function instantiateFromTemplate(Hearing $hearing, ?int $templateId, int $userId): Hearing
    {
        if ($hearing->preparationItems()->exists()) {
            throw ValidationException::withMessages([
                'template' => 'Preparation checklist already exists for this hearing.',
            ]);
        }

        $template = $templateId
            ? HearingPreparationTemplate::query()->with('items')->findOrFail($templateId)
            : $this->ensureDefaultTemplate((int) $hearing->chamber_id);

        abort_unless((int) $template->chamber_id === (int) $hearing->chamber_id, 404);

        return DB::transaction(function () use ($hearing, $template, $userId) {
            foreach ($template->items as $item) {
                HearingPreparationItem::create([
                    'chamber_id' => $hearing->chamber_id,
                    'hearing_id' => $hearing->id,
                    'template_item_id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'is_required' => $item->is_required,
                    'status' => 'pending',
                    'sort_order' => $item->sort_order,
                ]);
            }

            $this->hearings->update($hearing, [
                'preparation_status' => HearingPreparationStatus::InProgress->value,
            ], $userId);

            $this->audit($hearing, $userId, 'hearing.preparation.checklist_created', null, [
                'template_id' => $template->id,
                'items' => $template->items->count(),
            ]);

            return $hearing->fresh(['preparationItems', 'preparationDocuments.document']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addItem(Hearing $hearing, array $data, int $userId): HearingPreparationItem
    {
        $item = HearingPreparationItem::create([
            'chamber_id' => $hearing->chamber_id,
            'hearing_id' => $hearing->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_required' => (bool) ($data['is_required'] ?? true),
            'status' => 'pending',
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'sort_order' => $data['sort_order'] ?? (($hearing->preparationItems()->max('sort_order') ?? 0) + 1),
        ]);

        if (! empty($data['create_task'])) {
            $task = Task::create([
                'chamber_id' => $hearing->chamber_id,
                'matter_id' => $hearing->matter_id,
                'hearing_id' => $hearing->id,
                'title' => 'Prep: '.$item->title,
                'description' => $item->description,
                'assigned_to' => $item->assigned_to ?? $hearing->assigned_advocate_id,
                'created_by' => $userId,
                'status' => 'pending',
                'due_date' => $item->due_date,
                'priority' => 'normal',
            ]);
            $item->update(['task_id' => $task->id]);
        }

        $this->bumpInProgress($hearing, $userId);
        $this->audit($hearing, $userId, 'hearing.preparation.item_added', null, ['item_id' => $item->id]);

        return $item->fresh(['assignee', 'task']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(HearingPreparationItem $item, array $data, int $userId): HearingPreparationItem
    {
        $before = $item->only(['status', 'assigned_to', 'notes', 'due_date', 'title']);
        $item->update(collect($data)->only([
            'title', 'description', 'is_required', 'assigned_to', 'due_date', 'notes', 'document_id', 'sort_order',
        ])->all());

        if (array_key_exists('status', $data)) {
            $this->setItemStatus($item, (string) $data['status'], $userId, $data['notes'] ?? null);
        }

        $this->audit($item->hearing, $userId, 'hearing.preparation.item_updated', $before, $item->fresh()->only(array_keys($before)));

        return $item->fresh(['assignee', 'task', 'document']);
    }

    public function setItemStatus(HearingPreparationItem $item, string $status, int $userId, ?string $notes = null): HearingPreparationItem
    {
        if (! in_array($status, ['pending', 'completed', 'skipped'], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid checklist status.']);
        }

        $before = $item->status;
        $item->update([
            'status' => $status,
            'notes' => $notes ?? $item->notes,
            'completed_at' => $status === 'completed' ? now() : null,
            'completed_by' => $status === 'completed' ? $userId : null,
        ]);

        if ($item->task_id && $status === 'completed') {
            Task::query()->where('id', $item->task_id)->update(['status' => 'completed']);
        }

        $this->bumpInProgress($item->hearing, $userId);
        $this->audit($item->hearing, $userId, 'hearing.preparation.item_status', ['status' => $before], ['status' => $status, 'item_id' => $item->id]);

        return $item->fresh();
    }

    public function confirmReady(Hearing $hearing, int $userId, ?string $reason = null): Hearing
    {
        $progress = $this->progress($hearing->load('preparationItems'));
        if (! $progress['can_confirm_ready']) {
            throw ValidationException::withMessages([
                'preparation_status' => 'Required checklist items must be completed before confirming Ready. Progress alone is not confirmation.',
            ]);
        }

        return DB::transaction(function () use ($hearing, $userId, $reason) {
            $updated = $this->hearings->update($hearing, [
                'preparation_status' => HearingPreparationStatus::Ready->value,
            ], $userId);

            $updated->update([
                'preparation_confirmed_at' => now(),
                'preparation_confirmed_by' => $userId,
            ]);

            $this->audit($updated, $userId, 'hearing.preparation.confirmed_ready', null, [
                'reason' => $reason,
            ]);

            return $updated->fresh(['preparationItems', 'preparationConfirmedBy']);
        });
    }

    public function reopen(Hearing $hearing, int $userId, ?string $reason = null): Hearing
    {
        return DB::transaction(function () use ($hearing, $userId, $reason) {
            $updated = $this->hearings->update($hearing, [
                'preparation_status' => HearingPreparationStatus::InProgress->value,
            ], $userId);

            $updated->update([
                'preparation_confirmed_at' => null,
                'preparation_confirmed_by' => null,
            ]);

            $this->audit($updated, $userId, 'hearing.preparation.reopened', null, ['reason' => $reason]);

            return $updated->fresh(['preparationItems']);
        });
    }

    public function linkDocument(Hearing $hearing, int $documentId, int $userId, ?string $label = null): HearingPreparationDocument
    {
        $document = Document::query()->findOrFail($documentId);
        abort_unless((int) $document->chamber_id === (int) $hearing->chamber_id, 404);
        if ($hearing->matter_id && $document->matter_id && (int) $document->matter_id !== (int) $hearing->matter_id) {
            throw ValidationException::withMessages(['document_id' => 'Document must belong to the same matter.']);
        }

        $scan = $document->scan_status instanceof \BackedEnum
            ? $document->scan_status->value
            : (string) $document->scan_status;
        if (in_array($scan, ['infected', 'quarantined'], true)) {
            throw ValidationException::withMessages([
                'document_id' => 'Quarantined or infected documents cannot be linked to hearing preparation.',
            ]);
        }

        $row = HearingPreparationDocument::firstOrCreate(
            ['hearing_id' => $hearing->id, 'document_id' => $document->id],
            [
                'chamber_id' => $hearing->chamber_id,
                'label' => $label,
                'linked_by' => $userId,
            ]
        );

        $this->audit($hearing, $userId, 'hearing.preparation.document_linked', null, [
            'document_id' => $document->id,
        ]);

        return $row->load('document');
    }

    public function updateCaseBrief(Hearing $hearing, string $brief, int $userId): Hearing
    {
        $before = $hearing->case_brief;
        $hearing->update(['case_brief' => $brief]);
        $this->audit($hearing, $userId, 'hearing.preparation.case_brief', ['case_brief' => $before], ['case_brief' => $brief]);

        return $hearing->fresh();
    }

    private function bumpInProgress(Hearing $hearing, int $userId): void
    {
        $status = $hearing->preparation_status instanceof HearingPreparationStatus
            ? $hearing->preparation_status
            : HearingPreparationStatus::fromNullable((string) $hearing->preparation_status);

        if ($status === HearingPreparationStatus::NotStarted) {
            $this->hearings->update($hearing, [
                'preparation_status' => HearingPreparationStatus::InProgress->value,
            ], $userId);
        }

        if ($status === HearingPreparationStatus::Ready) {
            // Completing/changing items after Ready reopens preparation.
            $this->reopen($hearing->fresh(), $userId, 'Checklist changed after Ready');
        }
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function audit(Hearing $hearing, int $userId, string $event, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'chamber_id' => $hearing->chamber_id,
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => Hearing::class,
            'auditable_id' => $hearing->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()?->ip(),
        ]);
    }
}
