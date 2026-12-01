<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Rules\SafeEmail;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientsController extends Controller
{
    public function __construct(private readonly ClientService $clients) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Clients/Index', [
            'clients' => Client::forChamber($chamberId)
                ->latest()
                ->limit(100)
                ->get(['id', 'name', 'client_number', 'mobile', 'email', 'city', 'onboarding_status', 'created_at']),
        ]);
    }

    public function show(Client $client): Response
    {
        $this->authorize('view', $client);

        $client->loadCount('matters');

        return Inertia::render('Clients/Show', [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'client_number' => $client->client_number,
                'client_type' => $client->client_type,
                'contact_person' => $client->contact_person,
                'mobile' => $client->mobile,
                'email' => $client->email,
                'city' => $client->city,
                'state' => $client->state,
                'notes' => $client->notes,
                'onboarding_status' => $client->onboarding_status,
                'matters_count' => $client->matters_count,
                'created_at' => $client->created_at,
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Client::class);

        return Inertia::render('Clients/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $data = $this->validated($request);

        $this->clients->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('clients.index')->with('success', 'Client created.');
    }

    public function edit(Client $client): Response
    {
        $this->authorize('update', $client);

        return Inertia::render('Clients/Edit', [
            'client' => $client->only([
                'id', 'name', 'client_number', 'client_type', 'contact_person',
                'mobile', 'email', 'city', 'state', 'notes', 'onboarding_status',
            ]),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $this->validated($request, partial: true);
        $this->clients->update($client, $data);

        return redirect()->route('clients.show', $client)->with('success', 'Client updated.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Client archived.');
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'client_type' => [$required, 'in:individual,company,organization,other'],
            'name' => [$required, 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
