<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\HearingResource;
use App\Http\Resources\TaskResource;
use App\Models\Hearing;
use App\Services\HearingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class HearingController extends Controller
{
    public function __construct(private readonly HearingService $hearingService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Hearing::class);

        $chamberId = app('current_chamber_id');
        $view = $request->string('view')->toString() ?: 'list';

        $query = Hearing::query()
            ->with(['matter:id,title,matter_number', 'court:id,name', 'assignedAdvocate:id,name'])
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('court_id'), fn ($q) => $q->where('court_id', $request->integer('court_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('advocate_id'), function ($q) use ($request) {
                $advocateId = $request->integer('advocate_id');
                $q->where(function ($inner) use ($advocateId) {
                    $inner->where('assigned_advocate_id', $advocateId)
                        ->orWhere('supporting_advocate_id', $advocateId)
                        ->orWhereHas('assignments', fn ($a) => $a->where('user_id', $advocateId));
                });
            })
            ->when($request->filled('date_from'), fn ($q) => $q->where('scheduled_at', '>=', Carbon::parse($request->string('date_from'))->startOfDay()))
            ->when($request->filled('date_to'), fn ($q) => $q->where('scheduled_at', '<=', Carbon::parse($request->string('date_to'))->endOfDay()));

        if ($view === 'today') {
            $query->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
                ->whereNotIn('status', ['cancelled'])
                ->orderBy('scheduled_at');
        } elseif ($view === 'upcoming') {
            $query->where('scheduled_at', '>=', now())
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->orderBy('scheduled_at');
        } else {
            $query->orderByDesc('scheduled_at');
        }

        $paginator = $query->paginate(30)->appends($request->query());

        return HearingResource::collection($paginator)->additional([
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'view' => $view,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Hearing::class);

        $data = $request->validate($this->rules());
        $chamberId = app('current_chamber_id');

        $scheduledAt = $this->resolveScheduledAt($data);
        $advocateId = $data['assigned_advocate_id'] ?? null;
        $conflicts = $this->hearingService->detectAdvocateConflicts($chamberId, $advocateId, $scheduledAt);

        $hearing = $this->hearingService->create($chamberId, $data, $request->user()->id);

        return response()->json([
            'data' => HearingResource::make($hearing),
            'meta' => ['conflicts' => $conflicts],
        ], 201);
    }

    public function show(Hearing $hearing): JsonResponse
    {
        $this->authorize('view', $hearing);

        $hearing->load([
            'matter', 'court', 'courtCase', 'assignedAdvocate', 'supportingAdvocate',
            'assignments.user', 'outcomes', 'histories.changedBy:id,name',
        ]);

        return response()->json(['data' => HearingResource::make($hearing)]);
    }

    public function update(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('update', $hearing);

        $data = $request->validate($this->rules(partial: true));
        $chamberId = app('current_chamber_id');

        $scheduledAt = $this->resolveScheduledAt($data, $hearing);
        $advocateId = $data['assigned_advocate_id'] ?? $hearing->assigned_advocate_id;
        $conflicts = $this->hearingService->detectAdvocateConflicts($chamberId, $advocateId, $scheduledAt, $hearing->id);

        $hearing = $this->hearingService->update($hearing, $data, $request->user()->id);

        return response()->json([
            'data' => HearingResource::make($hearing),
            'meta' => ['conflicts' => $conflicts],
        ]);
    }

    public function complete(Request $request, Hearing $hearing): JsonResponse
    {
        $this->authorize('complete', $hearing);

        $data = $request->validate([
            'outcome' => ['required', 'string', 'max:255'],
            'outcome_summary' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
            'next_hearing_date' => ['nullable', 'date'],
            'next_hearing_time' => ['nullable', 'string', 'max:10'],
            'next_approximate_time' => ['nullable', 'string', 'max:50'],
            'next_hearing_type' => ['nullable', 'string', 'max:100'],
            'next_purpose' => ['nullable', 'string'],
            'confirm_next_hearing_date' => ['nullable', 'boolean'],
            'follow_up_tasks' => ['nullable', 'array'],
            'follow_up_tasks.*.title' => ['required_with:follow_up_tasks', 'string', 'max:255'],
            'follow_up_tasks.*.description' => ['nullable', 'string'],
            'follow_up_tasks.*.assigned_to' => ['nullable', 'exists:users,id'],
            'follow_up_tasks.*.due_date' => ['nullable', 'date'],
            'follow_up_tasks.*.priority' => ['nullable', 'string', 'max:50'],
            'fee' => ['nullable', 'array'],
            'fee.amount' => ['required_with:fee', 'numeric', 'min:0'],
            'fee.description' => ['nullable', 'string', 'max:255'],
            'fee.entry_date' => ['nullable', 'date'],
            'expense' => ['nullable', 'array'],
            'expense.amount' => ['required_with:expense', 'numeric', 'min:0'],
            'expense.description' => ['nullable', 'string', 'max:255'],
            'expense.expense_date' => ['nullable', 'date'],
            'expense.category' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $this->hearingService->complete($hearing, $data, $request->user()->id);

        return response()->json([
            'data' => [
                'hearing' => HearingResource::make($result['hearing']),
                'outcome' => $result['outcome'],
                'follow_up_tasks' => TaskResource::collection($result['follow_up_tasks']),
                'next_hearing' => $result['next_hearing'] ? HearingResource::make($result['next_hearing']) : null,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'matter_id' => [$required, 'exists:matters,id'],
            'court_case_id' => ['nullable', 'exists:court_cases,id'],
            'court_id' => ['nullable', 'exists:courts,id'],
            'hearing_date' => [$partial ? 'sometimes' : 'required_without:scheduled_at', 'date'],
            'scheduled_at' => [$partial ? 'sometimes' : 'required_without:hearing_date', 'date'],
            'hearing_time' => ['nullable', 'string', 'max:10'],
            'approximate_time' => ['nullable', 'string', 'max:50'],
            'bench' => ['nullable', 'string', 'max:255'],
            'courtroom' => ['nullable', 'string', 'max:255'],
            'item_number' => ['nullable', 'string', 'max:50'],
            'hearing_type' => ['nullable', 'string', 'max:100'],
            'purpose' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'assigned_advocate_id' => ['nullable', 'exists:users,id'],
            'supporting_advocate_id' => ['nullable', 'exists:users,id'],
            'preparation_status' => ['nullable', Rule::in(['not_started', 'in_progress', 'ready'])],
            'listing_status' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['scheduled', 'completed', 'adjourned', 'cancelled'])],
            'court_date_verified' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    protected function resolveScheduledAt(array $data, ?Hearing $existing = null): Carbon
    {
        if (isset($data['hearing_date'])) {
            $date = Carbon::parse($data['hearing_date']);
            if (! empty($data['hearing_time'])) {
                $parts = explode(':', $data['hearing_time']);

                return $date->setTime((int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0));
            }

            return $date->setTime(9, 0);
        }

        if (isset($data['scheduled_at'])) {
            return Carbon::parse($data['scheduled_at']);
        }

        return $existing?->scheduled_at ?? now();
    }
}