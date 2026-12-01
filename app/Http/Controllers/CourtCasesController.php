<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\CourtCase;
use App\Models\Matter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourtCasesController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('CourtCases/Index', [
            'cases' => CourtCase::forChamber($chamberId)
                ->with(['matter:id,title,matter_number', 'court:id,name'])
                ->latest()
                ->limit(100)
                ->get(['id', 'matter_id', 'court_id', 'case_number', 'cnr_number', 'title', 'case_type', 'status', 'filing_date']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Matter::class);

        return Inertia::render('CourtCases/Create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $validated = $this->validated($request);
        $case = CourtCase::create(array_merge($validated, [
            'chamber_id' => (int) app('current_chamber_id'),
        ]));

        return redirect()->route('matters.court-cases')->with('success', 'Court case created.');
    }

    public function edit(CourtCase $courtCase): Response
    {
        $this->authorize('create', Matter::class);

        return Inertia::render('CourtCases/Edit', array_merge($this->formOptions(), [
            'courtCase' => $courtCase->only([
                'id', 'matter_id', 'court_id', 'case_number', 'cnr_number', 'title', 'case_type', 'status', 'filing_date',
            ]),
        ]));
    }

    public function update(Request $request, CourtCase $courtCase): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $courtCase->update($this->validated($request, partial: true));

        return redirect()->route('matters.court-cases')->with('success', 'Court case updated.');
    }

    public function destroy(CourtCase $courtCase): RedirectResponse
    {
        $this->authorize('create', Matter::class);
        $courtCase->delete();

        return redirect()->route('matters.court-cases')->with('success', 'Court case removed.');
    }

    private function formOptions(): array
    {
        $chamberId = (int) app('current_chamber_id');

        return [
            'matters' => Matter::forChamber($chamberId)->orderBy('title')->limit(200)->get(['id', 'title', 'matter_number']),
            'courts' => Court::forChamber($chamberId)->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'matter_id' => ['nullable', 'exists:matters,id'],
            'court_id' => ['nullable', 'exists:courts,id'],
            'case_number' => [$required, 'string', 'max:255'],
            'cnr_number' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'case_type' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'filing_date' => ['nullable', 'date'],
        ]);
    }
}
