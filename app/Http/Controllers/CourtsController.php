<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Matter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourtsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Settings/Courts', [
            'courts' => Court::forChamber($chamberId)
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name', 'court_type', 'city', 'state', 'is_active']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Matter::class);

        return Inertia::render('Settings/CourtCreate');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $validated = $this->validated($request);
        Court::create(array_merge($validated, [
            'chamber_id' => (int) app('current_chamber_id'),
            'is_active' => $validated['is_active'] ?? true,
        ]));

        return redirect()->route('settings.courts')->with('success', 'Court created.');
    }

    public function edit(Court $court): Response
    {
        $this->authorize('create', Matter::class);

        return Inertia::render('Settings/CourtEdit', [
            'court' => $court->only(['id', 'name', 'court_type', 'city', 'state', 'is_active']),
        ]);
    }

    public function update(Request $request, Court $court): RedirectResponse
    {
        $this->authorize('create', Matter::class);

        $validated = $this->validated($request, partial: true);
        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = (bool) $validated['is_active'];
        }

        $court->update($validated);

        return redirect()->route('settings.courts')->with('success', 'Court updated.');
    }

    public function destroy(Court $court): RedirectResponse
    {
        $this->authorize('create', Matter::class);
        $court->delete();

        return redirect()->route('settings.courts')->with('success', 'Court removed.');
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:255'],
            'court_type' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
