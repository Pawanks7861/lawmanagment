<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalMessageController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function index(Request $request): JsonResponse
    {
        if ($request->filled('matter_id') && ! $this->portal->hasMatterAccess($request->user(), $request->integer('matter_id'))) {
            abort(404);
        }

        $client = Client::query()->where('portal_user_id', $request->user()->id)->first();

        $messages = ClientMessage::query()
            ->when($client, fn ($q) => $q->where('client_id', $client->id))
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json(['data' => $messages]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        if (! $this->portal->hasMatterAccess($request->user(), $validated['matter_id'])) {
            abort(404);
        }

        $client = Client::query()->where('portal_user_id', $request->user()->id)->firstOrFail();

        $message = ClientMessage::create([
            'chamber_id' => $request->user()->current_chamber_id,
            'client_id' => $client->id,
            'matter_id' => $validated['matter_id'],
            'sender_id' => $request->user()->id,
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'channel' => 'portal',
        ]);

        return response()->json(['data' => $message], 201);
    }
}