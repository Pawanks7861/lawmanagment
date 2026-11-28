<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskChecklistResource;
use App\Models\Task;
use App\Models\TaskChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskChecklistController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json([
            'data' => TaskChecklistResource::collection($task->checklists),
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $item = $task->checklists()->create($data);

        return response()->json(['data' => TaskChecklistResource::make($item)], 201);
    }

    public function update(Request $request, Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);

        abort_unless($checklist->task_id === $task->id, 404);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'is_completed' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $checklist->update($data);

        return response()->json(['data' => TaskChecklistResource::make($checklist)]);
    }

    public function destroy(Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);
        abort_unless($checklist->task_id === $task->id, 404);
        $checklist->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }
}