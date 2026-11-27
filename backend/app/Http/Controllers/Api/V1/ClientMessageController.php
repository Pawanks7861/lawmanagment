<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClientMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $messages = ClientMessage::query()
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->with('sender:id,name')
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json(['data' => $messages]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $message = ClientMessage::create(array_merge($validated, [
            'chamber_id' => app('current_chamber_id'),
            'sender_id' => $request->user()->id,
            'channel' => 'internal',
        ]));

        return response()->json(['data' => $message->load('sender:id,name')], 201);
    }
}