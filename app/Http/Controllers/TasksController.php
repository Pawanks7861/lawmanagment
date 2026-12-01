<?php

namespace App\Http\Controllers;

use App\Domain\Team\Enums\ChamberMemberStatus;
use App\Models\ChamberMember;
use App\Models\Matter;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TasksController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Tasks/Index', [
            'tasks' => Task::forChamber($chamberId)
                ->with(['assignee:id,name', 'matter:id,title,matter_number'])
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'status', 'priority', 'due_date', 'matter_id', 'assigned_to', 'created_at'])
                ->map(fn (Task $task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status instanceof \BackedEnum ? $task->status->value : $task->status,
                    'priority' => $task->priority,
                    'due_date' => $task->due_date?->toDateString(),
                    'assignee' => $task->assignee?->name,
                    'matter' => $task->matter?->title,
                ]),
        ]);
    }

    public function show(Task $task): Response
    {
        $this->authorize('view', $task);
        $task->load(['matter:id,title,matter_number', 'assignee:id,name,email']);

        return Inertia::render('Tasks/Show', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status instanceof \BackedEnum ? $task->status->value : $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'matter_id' => $task->matter_id,
                'assigned_to' => $task->assigned_to,
                'assignee' => $task->assignee?->only(['id', 'name', 'email']),
                'matter' => $task->matter?->only(['id', 'title', 'matter_number']),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Task::class);

        return Inertia::render('Tasks/Create', [
            'matters' => $this->matterOptions(),
            'members' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $this->validated($request);
        $data['chamber_id'] = (int) app('current_chamber_id');
        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'pending';
        $data['priority'] = $data['priority'] ?? 'medium';
        $data['matter_id'] = ($data['matter_id'] ?? null) ?: null;
        $data['assigned_to'] = ($data['assigned_to'] ?? null) ?: null;

        Task::query()->create($data);

        return redirect()->route('tasks.index')->with('success', 'Task created.');
    }

    public function edit(Task $task): Response
    {
        $this->authorize('update', $task);

        return Inertia::render('Tasks/Edit', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status instanceof \BackedEnum ? $task->status->value : $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'matter_id' => $task->matter_id,
                'assigned_to' => $task->assigned_to,
            ],
            'matters' => $this->matterOptions(),
            'members' => $this->memberOptions(),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $this->validated($request, partial: true);
        if (array_key_exists('matter_id', $data)) {
            $data['matter_id'] = $data['matter_id'] ?: null;
        }
        if (array_key_exists('assigned_to', $data)) {
            $data['assigned_to'] = $data['assigned_to'] ?: null;
        }
        $task->update($data);

        return redirect()->route('tasks.show', $task)->with('success', 'Task updated.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted.');
    }

    private function matterOptions()
    {
        return Matter::forChamber((int) app('current_chamber_id'))
            ->orderByDesc('id')
            ->get(['id', 'title', 'matter_number']);
    }

    private function memberOptions()
    {
        $chamberId = (int) app('current_chamber_id');

        return ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->where('status', ChamberMemberStatus::Active)
            ->with('user:id,name,email,designation')
            ->get()
            ->filter(fn (ChamberMember $member) => $member->user)
            ->map(fn (ChamberMember $member) => [
                'id' => $member->user_id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'designation' => $member->designation ?: $member->user?->designation,
            ])
            ->values();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $chamberId = (int) app('current_chamber_id');

        return $request->validate([
            'title' => [$required, 'string', 'max:255'],
            'matter_id' => ['nullable', 'exists:matters,id'],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('chamber_members', 'user_id')->where(fn ($q) => $q
                    ->where('chamber_id', $chamberId)
                    ->where('status', ChamberMemberStatus::Active->value)),
            ],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['pending', 'in_progress', 'blocked', 'completed', 'cancelled'])],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}
