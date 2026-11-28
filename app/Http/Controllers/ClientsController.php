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

    public function create(): Response
    {
        $this->authorize('create', Client::class);

        return Inertia::render('Clients/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $data = $request->validate([
            'client_type' => ['required', 'in:individual,company,organization,other'],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->clients->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('clients.index')->with('success', 'Client created.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Client archived.');
    }
}
