<?php

namespace App\Http\Controllers;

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
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'status', 'priority', 'due_date', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Task::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Tasks/Create', [
            'matters' => Matter::forChamber($chamberId)
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'matter_id' => ['nullable', 'exists:matters,id'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['pending', 'in_progress', 'blocked', 'completed', 'cancelled'])],
            'due_date' => ['nullable', 'date'],
        ]);

        $data['chamber_id'] = (int) app('current_chamber_id');
        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'pending';
        $data['priority'] = $data['priority'] ?? 'medium';
        $data['matter_id'] = $data['matter_id'] ?: null;

        Task::query()->create($data);

        return redirect()->route('tasks.index')->with('success', 'Task created.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted.');
    }
}
