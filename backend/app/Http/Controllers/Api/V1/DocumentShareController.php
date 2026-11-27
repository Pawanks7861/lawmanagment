<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentShareController extends Controller
{
    public function index(Document $document): JsonResponse
    {
        $this->authorize('view', $document);

        $shares = $document->shares()->with(['sharedWith:id,name,email', 'sharer:id,name'])->get();

        return response()->json(['data' => $shares]);
    }

    public function store(Request $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'shared_with_user_id' => ['required', 'integer', 'exists:users,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $user = User::query()->findOrFail($validated['shared_with_user_id']);
        if (! $user->hasRole('client')) {
            abort(422, 'Shares are restricted to client portal users.');
        }

        $share = DocumentShare::create([
            'chamber_id' => $document->chamber_id,
            'document_id' => $document->id,
            'shared_with_user_id' => $validated['shared_with_user_id'],
            'shared_by' => $request->user()->id,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return response()->json(['data' => $share->load('sharedWith:id,name,email')], 201);
    }

    public function destroy(Document $document, DocumentShare $share): JsonResponse
    {
        $this->authorize('update', $document);

        if ((int) $share->document_id !== (int) $document->id) {
            abort(404);
        }

        $share->delete();

        return response()->json(['message' => 'Share removed.']);
    }
}