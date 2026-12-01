<?php

namespace App\Http\Controllers;

use App\Domain\Team\Enums\ChamberMemberStatus;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Rules\SafeEmail;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
                ->with(['assignedAdvocate:id,name'])
                ->latest()
                ->limit(100)
                ->get([
                    'id', 'name', 'client_number', 'client_type', 'contact_person',
                    'mobile', 'email', 'city', 'onboarding_status', 'assigned_advocate_id', 'created_at',
                ]),
        ]);
    }

    public function show(Client $client): Response
    {
        $this->authorize('view', $client);

        $client->loadCount('matters');
        $client->load(['assignedAdvocate:id,name']);

        return Inertia::render('Clients/Show', [
            'client' => $this->clientPayload($client),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Client::class);

        return Inertia::render('Clients/Create', [
            'advocates' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $data = $this->validated($request);

        $client = $this->clients->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('clients.show', $client)->with('success', 'Client created.');
    }

    public function edit(Client $client): Response
    {
        $this->authorize('update', $client);

        return Inertia::render('Clients/Edit', [
            'client' => $this->clientPayload($client->loadMissing(['assignedAdvocate:id,name'])),
            'advocates' => $this->memberOptions(),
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

    private function clientPayload(Client $client): array
    {
        return [
            'id' => $client->id,
            'name' => $client->name,
            'client_number' => $client->client_number,
            'client_type' => $client->client_type,
            'contact_person' => $client->contact_person,
            'mobile' => $client->mobile,
            'alt_mobile' => $client->alt_mobile,
            'email' => $client->email,
            'address' => $client->address,
            'city' => $client->city,
            'state' => $client->state,
            'district' => $client->district,
            'pin_code' => $client->pin_code,
            'country' => $client->country,
            'preferred_language' => $client->preferred_language,
            'notes' => $client->notes,
            'onboarding_status' => $client->onboarding_status,
            'assigned_advocate_id' => $client->assigned_advocate_id,
            'assigned_advocate' => $client->relationLoaded('assignedAdvocate') && $client->assignedAdvocate
                ? ['id' => $client->assignedAdvocate->id, 'name' => $client->assignedAdvocate->name]
                : null,
            'matters_count' => $client->matters_count ?? null,
            'created_at' => $client->created_at,
        ];
    }

    private function memberOptions()
    {
        $chamberId = (int) app('current_chamber_id');

        return ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->where('status', ChamberMemberStatus::Active)
            ->with('user:id,name,email,designation')
            ->get()
            ->filter(fn (ChamberMember $member) => $member->user)
            ->map(fn (ChamberMember $member) => [
                'id' => $member->user_id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'designation' => $member->designation ?: $member->user?->designation,
            ])
            ->values();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $chamberId = (int) app('current_chamber_id');

        return $request->validate([
            'client_type' => [$required, 'in:individual,company,organization,other'],
            'name' => [$required, 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'alt_mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:255'],
            'preferred_language' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'onboarding_status' => ['nullable', 'string', 'max:50'],
            'assigned_advocate_id' => [
                'nullable',
                'integer',
                Rule::exists('chamber_members', 'user_id')->where(fn ($q) => $q
                    ->where('chamber_id', $chamberId)
                    ->where('status', ChamberMemberStatus::Active->value)),
            ],
        ]);
    }
}
