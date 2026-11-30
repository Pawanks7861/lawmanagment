<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Matter;
use App\Services\MatterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MattersController extends Controller
{
    public function __construct(private readonly MatterService $matters) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Matter::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Matters/Index', [
            'matters' => Matter::forChamber($chamberId)
                ->with(['client:id,name'])
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'matter_number', 'status', 'client_id', 'created_at']),
        ]);
    }

    public function show(Matter $matter): Response
    {
        $this->authorize('view', $matter);

        $matter->load(['client:id,name,client_number']);

        return Inertia::render('Matters/Show', [
            'matter' => [
                'id' => $matter->id,
                'title' => $matter->title,
                'matter_number' => $matter->matter_number,
                'status' => $matter->status,
                'priority' => $matter->priority,
                'description' => $matter->description,
                'client' => $matter->client,
                'created_at' => $matter->created_at,
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Matter::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Matters/Create', [
            'clients' => Client::forChamber($chamberId)
                ->orderBy('name')
                ->get(['id', 'name', 'client_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'exists:clients,id'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $this->matters->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('matters.index')->with('success', 'Matter created.');
    }

    public function destroy(Matter $matter): RedirectResponse
    {
        $this->authorize('delete', $matter);
        $matter->delete();

        return redirect()->route('matters.index')->with('success', 'Matter archived.');
    }
}
