<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMatterNoteRequest;
use App\Http\Resources\MatterNoteResource;
use App\Models\Matter;
use App\Models\MatterNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MatterNoteController extends Controller
{
    public function index(Request $request, Matter $matter): AnonymousResourceCollection
    {
        $this->authorize('view', $matter);

        $notes = $matter->notes()->with('user:id,name')->latest()->get();

        return MatterNoteResource::collection($notes);
    }

    public function store(StoreMatterNoteRequest $request, Matter $matter): JsonResponse
    {
        $this->authorize('update', $matter);

        $note = MatterNote::create([
            'chamber_id' => $matter->chamber_id,
            'matter_id' => $matter->id,
            'user_id' => $request->user()->id,
            'body' => $request->string('body')->toString(),
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return response()->json([
            'data' => MatterNoteResource::make($note->load('user')),
        ], 201);
    }

    public function destroy(Matter $matter, MatterNote $note): JsonResponse
    {
        $this->authorize('update', $matter);

        if ($note->matter_id !== $matter->id) {
            abort(404);
        }

        $note->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }
}