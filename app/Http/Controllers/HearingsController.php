<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\Matter;
use App\Services\HearingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'created_at']),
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

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Hearings/Create', [
            'matters' => Matter::forChamber($chamberId)
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Hearing::class);

        $data = $request->validate([
            'matter_id' => ['required', 'exists:matters,id'],
            'scheduled_at' => ['required', 'date'],
            'hearing_type' => ['nullable', 'string', 'max:100'],
            'courtroom' => ['nullable', 'string', 'max:255'],
            'bench' => ['nullable', 'string', 'max:255'],
        ]);

        $this->hearings->create((int) app('current_chamber_id'), $data, $request->user()->id);

        return redirect()->route('hearings.index')->with('success', 'Hearing scheduled.');
    }

    public function destroy(Hearing $hearing): RedirectResponse
    {
        $this->authorize('delete', $hearing);
        $hearing->delete();

        return redirect()->route('hearings.index')->with('success', 'Hearing removed.');
    }
}
