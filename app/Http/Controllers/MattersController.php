<?php

namespace App\Http\Controllers;

use App\Domain\Team\Enums\ChamberMemberStatus;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Services\MatterCategoryService;
use App\Services\MatterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MattersController extends Controller
{
    public function __construct(
        private readonly MatterService $matters,
        private readonly MatterCategoryService $categories,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Matter::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Matters/Index', [
            'matters' => Matter::forChamber($chamberId)
                ->with(['client:id,name', 'category:id,name', 'assignedAdvocate:id,name'])
                ->latest()
                ->limit(100)
                ->get([
                    'id', 'title', 'matter_number', 'status', 'priority', 'stage',
                    'client_id', 'category_id', 'assigned_advocate_id', 'opened_date', 'created_at',
                ]),
        ]);
    }

    public function show(Matter $matter): Response
    {
        $this->authorize('view', $matter);

        $matter->load([
            'client:id,name,client_number',
            'category:id,name',
            'assignedAdvocate:id,name',
        ]);

        return Inertia::render('Matters/Show', [
            'matter' => $this->matterPayload($matter),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Matter::class);

        return Inertia::render('Matters/Create', [
            'clients' => $this->clientOptions(),
            'categories' => $this->categoryOptions(),
            'advocates' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $data = $this->validated($request);
        $matter = $this->matters->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('matters.show', $matter)->with('success', 'Matter created.');
    }

    public function edit(Matter $matter): Response
    {
        $this->authorize('update', $matter);

        return Inertia::render('Matters/Edit', [
            'matter' => $this->matterPayload($matter->loadMissing(['client:id,name,client_number'])),
            'clients' => $this->clientOptions(),
            'categories' => $this->categoryOptions(),
            'advocates' => $this->memberOptions(),
        ]);
    }

    public function update(Request $request, Matter $matter): RedirectResponse
    {
        $this->authorize('update', $matter);

        $data = $this->validated($request, partial: true);
        $this->matters->update($matter, $data, $request->user()->id, $request->input('reason'));

        return redirect()->route('matters.show', $matter)->with('success', 'Matter updated.');
    }

    public function destroy(Matter $matter): RedirectResponse
    {
        $this->authorize('delete', $matter);
        $matter->delete();

        return redirect()->route('matters.index')->with('success', 'Matter archived.');
    }

    private function matterPayload(Matter $matter): array
    {
        return [
            'id' => $matter->id,
            'title' => $matter->title,
            'matter_number' => $matter->matter_number,
            'client_id' => $matter->client_id,
            'category_id' => $matter->category_id,
            'assigned_advocate_id' => $matter->assigned_advocate_id,
            'opened_date' => $matter->opened_date?->format('Y-m-d'),
            'priority' => $matter->priority,
            'stage' => $matter->stage,
            'status' => $matter->status instanceof \BackedEnum ? $matter->status->value : $matter->status,
            'fee_arrangement' => $matter->fee_arrangement,
            'confidentiality' => $matter->confidentiality,
            'description' => $matter->description,
            'client' => $matter->relationLoaded('client') ? $matter->client : null,
            'category' => $matter->relationLoaded('category') ? $matter->category : null,
            'assigned_advocate' => $matter->relationLoaded('assignedAdvocate')
                ? ($matter->assignedAdvocate ? [
                    'id' => $matter->assignedAdvocate->id,
                    'name' => $matter->assignedAdvocate->name,
                ] : null)
                : null,
            'created_at' => $matter->created_at,
        ];
    }

    private function clientOptions()
    {
        return Client::forChamber((int) app('current_chamber_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'client_number']);
    }

    private function categoryOptions()
    {
        $chamberId = (int) app('current_chamber_id');
        $this->categories->ensureDefaults($chamberId);

        return MatterCategory::forChamber($chamberId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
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
            'title' => [$required, 'string', 'max:255'],
            'client_id' => [$required, 'exists:clients,id'],
            'category_id' => ['nullable', 'exists:matter_categories,id'],
            'assigned_advocate_id' => [
                'nullable',
                'integer',
                Rule::exists('chamber_members', 'user_id')->where(fn ($q) => $q
                    ->where('chamber_id', $chamberId)
                    ->where('status', ChamberMemberStatus::Active->value)),
            ],
            'opened_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', 'max:50'],
            'stage' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['open', 'on_hold', 'closed'])],
            'fee_arrangement' => ['nullable', 'string', 'max:100'],
            'confidentiality' => ['nullable', Rule::in(['standard', 'restricted', 'highly_confidential'])],
        ]);
    }
}
