<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\Matter;
use App\Services\HearingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HearingsController extends Controller
{
    public function __construct(private readonly HearingService $hearings) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Hearing::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Hearings/Index', [
            'hearings' => Hearing::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->orderByDesc('scheduled_at')
                ->limit(100)
                ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'courtroom', 'created_at']),
        ]);
    }

    public function show(Hearing $hearing): Response
    {
        $this->authorize('view', $hearing);
        $hearing->load(['matter:id,title,matter_number']);

        return Inertia::render('Hearings/Show', [
            'hearing' => [
                'id' => $hearing->id,
                'matter_id' => $hearing->matter_id,
                'scheduled_at' => optional($hearing->scheduled_at)?->format('Y-m-d\TH:i'),
                'hearing_type' => $hearing->hearing_type,
                'status' => $hearing->status instanceof \BackedEnum ? $hearing->status->value : $hearing->status,
                'courtroom' => $hearing->courtroom,
                'bench' => $hearing->bench,
                'notes' => $hearing->notes,
                'matter' => $hearing->matter?->only(['id', 'title', 'matter_number']),
            ],
        ]);
    }

    public function diary(Request $request): Response
    {
        $this->authorize('viewAny', Hearing::class);

        $chamberId = (int) app('current_chamber_id');
        $day = $request->date('date') ?? now();

        return Inertia::render('Hearings/Diary', [
            'date' => $day->toDateString(),
            'hearings' => Hearing::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->whereDate('scheduled_at', $day->toDateString())
                ->orderBy('scheduled_at')
                ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'courtroom', 'bench']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Hearing::class);

        return Inertia::render('Hearings/Create', [
            'matters' => $this->matterOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Hearing::class);

        $data = $this->validated($request);
        $this->hearings->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('hearings.index')->with('success', 'Hearing scheduled.');
    }

    public function edit(Hearing $hearing): Response
    {
        $this->authorize('update', $hearing);

        return Inertia::render('Hearings/Edit', [
            'hearing' => [
                'id' => $hearing->id,
                'matter_id' => $hearing->matter_id,
                'scheduled_at' => optional($hearing->scheduled_at)?->format('Y-m-d\TH:i'),
                'hearing_type' => $hearing->hearing_type,
                'status' => $hearing->status instanceof \BackedEnum ? $hearing->status->value : $hearing->status,
                'courtroom' => $hearing->courtroom,
                'bench' => $hearing->bench,
                'notes' => $hearing->notes,
            ],
            'matters' => $this->matterOptions(),
        ]);
    }

    public function update(Request $request, Hearing $hearing): RedirectResponse
    {
        $this->authorize('update', $hearing);

        $data = $this->validated($request, partial: true);
        $this->hearings->update($hearing, $data, $request->user()->id);

        return redirect()->route('hearings.show', $hearing)->with('success', 'Hearing updated.');
    }

    public function destroy(Hearing $hearing): RedirectResponse
    {
        $this->authorize('delete', $hearing);
        $hearing->delete();

        return redirect()->route('hearings.index')->with('success', 'Hearing removed.');
    }

    private function matterOptions()
    {
        return Matter::forChamber((int) app('current_chamber_id'))
            ->orderByDesc('id')
            ->get(['id', 'title', 'matter_number']);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'matter_id' => [$required, 'exists:matters,id'],
            'scheduled_at' => [$required, 'date'],
            'hearing_type' => ['nullable', 'string', 'max:100'],
            'courtroom' => ['nullable', 'string', 'max:255'],
            'bench' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['scheduled', 'completed', 'adjourned', 'cancelled'])],
        ]);
    }
}
