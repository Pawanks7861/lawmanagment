<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskCommentResource;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json([
            'data' => TaskCommentResource::collection($task->comments()->with('user:id,name')->get()),
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate(['body' => ['required', 'string']]);
        $comment = $task->comments()->create([
            'body' => $data['body'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'data' => TaskCommentResource::make($comment->load('user:id,name')),
        ], 201);
    }

    public function destroy(Task $task, TaskComment $comment): JsonResponse
    {
        $this->authorize('update', $task);
        abort_unless($comment->task_id === $task->id, 404);
        $comment->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }
}