<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMatterAssignmentRequest;
use App\Http\Resources\MatterAssignmentResource;
use App\Models\Matter;
use App\Models\MatterAssignment;
use App\Services\MatterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MatterAssignmentController extends Controller
{
    public function __construct(private readonly MatterService $matterService) {}

    public function index(Request $request, Matter $matter): AnonymousResourceCollection
    {
        $this->authorize('view', $matter);

        $assignments = $matter->assignments()->with('user:id,name')->get();

        return MatterAssignmentResource::collection($assignments);
    }

    public function store(StoreMatterAssignmentRequest $request, Matter $matter): JsonResponse
    {
        $this->authorize('update', $matter);

        $assignment = MatterAssignment::create([
            'chamber_id' => $matter->chamber_id,
            'matter_id' => $matter->id,
            'user_id' => $request->integer('user_id'),
            'role' => $request->input('role'),
            'assigned_at' => now(),
        ]);

        $this->matterService->recordEvent(
            $matter,
            'assignment_added',
            'Team member assigned',
            'A user was assigned to this matter.',
            $request->user()->id,
            ['user_id' => $assignment->user_id]
        );

        return response()->json([
            'data' => MatterAssignmentResource::make($assignment->load('user')),
        ], 201);
    }

    public function destroy(Matter $matter, MatterAssignment $assignment): JsonResponse
    {
        $this->authorize('update', $matter);

        if ($assignment->matter_id !== $matter->id) {
            abort(404);
        }

        $assignment->delete();

        $this->matterService->recordEvent(
            $matter,
            'assignment_removed',
            'Team assignment removed',
            'A user assignment was removed from this matter.',
            request()->user()?->id ?? null
        );

        return response()->json(['meta' => ['deleted' => true]]);
    }
}