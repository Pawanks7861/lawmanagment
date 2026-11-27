<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\HearingResource;
use App\Models\CourtOrder;
use App\Models\CourtSyncProposal;
use App\Models\Hearing;
use App\Models\HearingPreparationItem;
use App\Models\HearingPreparationTemplate;
use App\Models\Task;
use App\Services\HearingPreparationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HearingPreparationController extends Controller
{
    public function __construct(private readonly HearingPreparationService $prep) {}

    public function workspace(Hearing $hearing): JsonResponse
    {
        $this->authorize('view', $hearing);
        $hearing->load([
            'matter.client', 'matter.matterParties.party', 'court', 'courtCase.parties.party',
            'assignedAdvocate', 'supportingAdvocate', 'assignments.user',
            'outcomes', 'histories.changedBy', 'preparationItems.assignee', 'preparationItems.task',
            'preparationDocuments.document',
        ]);

        $orders = CourtOrder::query()
            ->where(function ($q) use ($hearing) {
                $q->where('hearing_id', $hearing->id)
                    ->orWhere('court_case_id', $hearing->court_case_id)
                    ->orWhere('matter_id', $hearing->matter_id);
            })
            ->orderByDesc('order_date')
            ->limit(30)
            ->get();

        $tasks = Task::query()
            ->where('hearing_id', $hearing->id)
            ->orderByDesc('id')
            ->get();

        $pendingUpdates = CourtSyncProposal::query()
            ->where('court_case_id', $hearing->court_case_id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $previous = Hearing::query()
            ->where('matter_id', $hearing->matter_id)
            ->where('id', '!=', $hearing->id)
            ->where('scheduled_at', '<', $hearing->scheduled_at)
            ->orderByDesc('scheduled_at')
            ->with('outcomes')
            ->first();

        return response()->json([
            'data' => [
                'hearing' => HearingResource::make($hearing),
                'progress' => $this->prep->progress($hearing),
                'preparation_items' => $hearing->preparationItems,
                'linked_documents' => $hearing->preparationDocuments,
                'orders' => $orders,
                'tasks' => $tasks,
                'court_updates_pending' => $pendingUpdates,
                'previous_hearing' => $previous,
                'meta' => [
                    'readiness_note' => 'Checklist progress is not a legal readiness score or court certification.',
                    'orders_note' => 'Phase 6A discoveries remain separate until accepted into local court orders.',
                ],
            ],
        ]);
    }

    public function templates(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Hearing::class);
        $chamberId = (int) (app('current_chamber_id') ?? $request->user()?->current_chamber_id);
        $this->prep->ensureDefaultTemplate($chamberId);

        $rows = HearingPreparationTemplate::query()
            ->with('items')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function instantiate(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $data = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:hearing_preparation_templates,id'],
        ]);

        $hearing = $this->prep->instantiateFromTemplate($hearing, $data['template_id'] ?? null, (int) $request->user()->id);

        return response()->json([
            'data' => [
                'hearing' => HearingResource::make($hearing),
                'preparation_items' => $hearing->preparationItems,
                'progress' => $this->prep->progress($hearing),
            ],
        ], 201);
    }

    public function storeItem(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_required' => ['sometimes', 'boolean'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'create_task' => ['sometimes', 'boolean'],
        ]);

        $item = $this->prep->addItem($hearing, $data, (int) $request->user()->id);

        return response()->json(['data' => $item], 201);
    }

    public function updateItem(Request $request, Hearing $hearing, HearingPreparationItem $item): JsonResponse
    {
        $this->authorize('update', $hearing);
        abort_unless((int) $item->hearing_id === (int) $hearing->id, 404);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_required' => ['sometimes', 'boolean'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:pending,completed,skipped'],
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
        ]);

        return response()->json(['data' => $this->prep->updateItem($item, $data, (int) $request->user()->id)]);
    }

    public function confirmReady(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        if (! $request->user()?->can('hearings.update')) {
            abort(403);
        }

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $updated = $this->prep->confirmReady($hearing, (int) $request->user()->id, $data['reason'] ?? null);

        return response()->json([
            'data' => HearingResource::make($updated),
            'meta' => ['progress' => $this->prep->progress($updated)],
        ]);
    }

    public function reopen(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $updated = $this->prep->reopen($hearing, (int) $request->user()->id, $data['reason'] ?? null);

        return response()->json(['data' => HearingResource::make($updated)]);
    }

    public function linkDocument(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $data = $request->validate([
            'document_id' => ['required', 'integer', 'exists:documents,id'],
            'label' => ['nullable', 'string', 'max:80'],
        ]);

        $row = $this->prep->linkDocument($hearing, (int) $data['document_id'], (int) $request->user()->id, $data['label'] ?? null);

        return response()->json(['data' => $row], 201);
    }

    public function updateBrief(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $data = $request->validate(['case_brief' => ['required', 'string']]);

        return response()->json([
            'data' => HearingResource::make(
                $this->prep->updateCaseBrief($hearing, $data['case_brief'], (int) $request->user()->id)
            ),
        ]);
    }

    public function draftClientUpdate(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);
        $hearing->load(['matter.client', 'courtCase', 'outcomes']);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
        ]);

        $outcome = $hearing->outcomes()->latest('id')->first();
        $summary = $data['summary'] ?? trim(
            'Hearing update for '.($hearing->courtCase?->case_number ?? 'matter').".\n"
            .'Date: '.optional($hearing->scheduled_at)->toDateString().".\n"
            .'Outcome: '.($outcome?->outcome ?? 'to be confirmed').".\n"
            .($outcome?->summary ?? '')
        );

        $update = \App\Models\ClientUpdate::create([
            'chamber_id' => $hearing->chamber_id,
            'client_id' => $hearing->matter?->client_id,
            'matter_id' => $hearing->matter_id,
            'title' => $data['title'] ?? 'Hearing update — '.($hearing->courtCase?->case_number ?? 'matter'),
            'summary' => $summary,
            'visible_to_client' => false,
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]);

        return response()->json([
            'data' => $update,
            'meta' => [
                'published' => false,
                'note' => 'Draft only. Approve via Client Updates before portal visibility.',
            ],
        ], 201);
    }
}
