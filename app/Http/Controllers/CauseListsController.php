<?php

namespace App\Http\Controllers;

use App\Models\CauseList;
use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CauseListsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('CauseLists/Index', [
            'causeLists' => CauseList::forChamber($chamberId)
                ->with(['court:id,name'])
                ->latest()
                ->limit(100)
                ->get(['id', 'court_id', 'list_date', 'source', 'source_type', 'verified', 'notes']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('CauseLists/Create', [
            'courts' => Court::forChamber((int) app('current_chamber_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'court_id' => ['nullable', 'exists:courts,id'],
            'list_date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
            'source_type' => ['nullable', Rule::in(['manual', 'file_import', 'authorized_api'])],
            'notes' => ['nullable', 'string'],
        ]);

        $data['chamber_id'] = (int) app('current_chamber_id');
        $data['source_type'] = $data['source_type'] ?? 'manual';
        $data['verified'] = false;

        CauseList::create($data);

        return redirect()->route('cause-lists.index')->with('success', 'Cause list created.');
    }

    public function destroy(CauseList $causeList): RedirectResponse
    {
        $causeList->delete();

        return redirect()->route('cause-lists.index')->with('success', 'Cause list removed.');
    }
}
