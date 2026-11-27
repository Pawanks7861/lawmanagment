<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Hearing;
use App\Models\HearingPreparationItem;
use App\Models\Task;
use App\Services\HearingPreparationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HearingPreparationReportController extends Controller
{
    public function __construct(private readonly HearingPreparationService $prep) {}

    public function daily(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Hearing::class);
        $date = Carbon::parse($request->query('date', now(config('app.timezone'))->toDateString()), config('app.timezone'));

        $rows = Hearing::query()
            ->with(['court:id,name', 'courtCase:id,case_number', 'assignedAdvocate:id,name', 'preparationItems'])
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay()->utc(), $date->copy()->endOfDay()->utc()])
            ->orderBy('scheduled_at')
            ->get()
            ->map(function (Hearing $h) {
                $progress = $this->prep->progress($h);
                $pending = $h->preparationItems->where('status', '!=', 'completed')->count();
                $overdue = Task::query()
                    ->where('hearing_id', $h->id)
                    ->where('status', '!=', 'completed')
                    ->whereDate('due_date', '<', now()->toDateString())
                    ->count();

                return [
                    'hearing_id' => $h->id,
                    'hearing_date' => $h->scheduled_at?->toDateString(),
                    'court' => $h->court?->name,
                    'case_number' => $h->courtCase?->case_number,
                    'advocate' => $h->assignedAdvocate?->name,
                    'preparation_status' => $h->preparation_status instanceof \BackedEnum
                        ? $h->preparation_status->value
                        : $h->preparation_status,
                    'pending_items' => $pending,
                    'overdue_tasks' => $overdue,
                    'progress' => $progress,
                ];
            });

        return response()->json(['data' => $rows]);
    }

    public function workload(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Hearing::class);
        $advocateId = $request->integer('advocate_id') ?: (int) $request->user()->id;

        $upcoming = Hearing::query()
            ->where('status', 'scheduled')
            ->where('assigned_advocate_id', $advocateId)
            ->where('scheduled_at', '>=', now())
            ->count();

        $awaitingPrep = Hearing::query()
            ->where('status', 'scheduled')
            ->where('assigned_advocate_id', $advocateId)
            ->where(function ($q) {
                $q->whereNull('preparation_status')->orWhere('preparation_status', '!=', 'ready');
            })
            ->where('scheduled_at', '>=', now())
            ->count();

        $pendingTasks = Task::query()
            ->where('assigned_to', $advocateId)
            ->where('status', '!=', 'completed')
            ->count();

        $overdueTasks = Task::query()
            ->where('assigned_to', $advocateId)
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        return response()->json([
            'data' => [
                'advocate_id' => $advocateId,
                'upcoming_hearings' => $upcoming,
                'hearings_awaiting_preparation' => $awaitingPrep,
                'pending_review_tasks' => $pendingTasks,
                'overdue_tasks' => $overdueTasks,
            ],
        ]);
    }

    public function summary(Hearing $hearing): JsonResponse
    {
        $this->authorize('view', $hearing);
        $hearing->load([
            'matter.client', 'court', 'courtCase', 'assignedAdvocate', 'supportingAdvocate',
            'preparationItems.assignee', 'preparationDocuments.document', 'assignments.user',
        ]);

        return response()->json([
            'data' => [
                'hearing' => $hearing,
                'progress' => $this->prep->progress($hearing),
                'checklist' => $hearing->preparationItems,
                'team' => [
                    'lead' => $hearing->assignedAdvocate,
                    'supporting' => $hearing->supportingAdvocate,
                    'assignments' => $hearing->assignments,
                ],
                'documents' => $hearing->preparationDocuments,
                'case_brief' => $hearing->case_brief,
                'meta' => [
                    'confidential' => true,
                    'note' => 'Internal preparation notes must not be exported to client portal automatically.',
                ],
            ],
        ]);
    }
}
