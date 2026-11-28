<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TasksController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        $tasks = Task::forChamber($chamberId)
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'status', 'priority', 'due_date', 'created_at']);

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
        ]);
    }
}
