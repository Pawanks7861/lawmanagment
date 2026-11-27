<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Task\Enums\TaskStatus;
use App\Domain\Task\Services\TaskTransitionService;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function __construct(private readonly TaskTransitionService $taskTransitions) {}

    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $this->authorize('viewAny', Task::class);

        if ($request->string('layout')->toString() === 'kanban') {
            $statuses = ['pending', 'in_progress', 'blocked', 'completed', 'cancelled'];
            $columns = [];
            foreach ($statuses as $status) {
                $columns[$status] = TaskResource::collection(
                    Task::query()
                        ->with(['matter:id,title,matter_number', 'assignee:id,name'])
                        ->where('status', $status)
                        ->orderBy('due_date')
                        ->limit(100)
                        ->get()
                );
            }

            return response()->json(['data' => $columns]);
        }

        $paginator = Task::query()
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('hearing_id'), fn ($q) => $q->where('hearing_id', $request->integer('hearing_id')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->appends($request->query());

        return TaskResource::collection($paginator);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Task::class);

        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $task = Task::create($data);

        return response()->json(['data' => TaskResource::make($task->load(['matter', 'assignee']))], 201);
    }

    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $task->load(['matter', 'assignee', 'checklists', 'comments.user']);

        return response()->json(['data' => TaskResource::make($task)]);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $this->validated($request, partial: true);
        if (isset($data['status'])) {
            $task = $this->taskTransitions->transition(
                $task,
                TaskStatus::from($data['status']),
                TransitionContext::fromRequest($request->user()->id)
            );
            unset($data['status']);
        }

        if ($data !== []) {
            $task->update($data);
        }

        return response()->json(['data' => TaskResource::make($task->fresh(['matter', 'assignee']))]);
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }

    public function myTasks(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->with(['matter:id,title,matter_number'])
            ->where('assigned_to', $request->user()->id)
            ->orderBy('due_date')
            ->paginate(30);

        return TaskResource::collection($tasks);
    }

    public function overdue(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->paginate(30);

        return TaskResource::collection($tasks);
    }

    public function dueToday(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereDate('due_date', now()->toDateString())
            ->orderBy('title')
            ->paginate(30);

        return TaskResource::collection($tasks);
    }

    public function reassign(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $task->update($data);

        return response()->json(['data' => TaskResource::make($task->fresh('assignee'))]);
    }

    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'in_progress', 'blocked', 'completed', 'cancelled'])],
        ]);

        $task = $this->taskTransitions->transition(
            $task,
            TaskStatus::from($data['status']),
            TransitionContext::fromRequest($request->user()->id)
        );

        return response()->json(['data' => TaskResource::make($task)]);
    }

    protected function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'matter_id' => ['nullable', 'exists:matters,id'],
            'hearing_id' => ['nullable', 'exists:hearings,id'],
            'title' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'priority' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['pending', 'in_progress', 'blocked', 'completed', 'cancelled'])],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}