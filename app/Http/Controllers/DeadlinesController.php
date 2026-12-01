<?php

namespace App\Http\Controllers;

use App\Models\LegalDeadline;
use App\Models\Matter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeadlinesController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Deadlines/Index', [
            'deadlines' => LegalDeadline::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->orderBy('due_date')
                ->limit(100)
                ->get(['id', 'matter_id', 'title', 'due_date', 'deadline_type', 'status', 'verification_status']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Deadlines/Create', [
            'matters' => Matter::forChamber((int) app('current_chamber_id'))
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['chamber_id'] = (int) app('current_chamber_id');
        $data['created_by'] = $request->user()->id;
        $data['verification_status'] = $data['verification_status'] ?? 'unverified';
        $data['status'] = $data['status'] ?? 'pending';

        LegalDeadline::create($data);

        return redirect()->route('deadlines.index')->with('success', 'Deadline created.');
    }

    public function edit(LegalDeadline $deadline): Response
    {
        return Inertia::render('Deadlines/Edit', [
            'deadline' => [
                'id' => $deadline->id,
                'title' => $deadline->title,
                'description' => $deadline->description,
                'due_date' => $deadline->due_date?->toDateString(),
                'deadline_type' => $deadline->deadline_type,
                'matter_id' => $deadline->matter_id,
                'status' => $deadline->status instanceof \BackedEnum ? $deadline->status->value : $deadline->status,
                'verification_status' => $deadline->verification_status instanceof \BackedEnum
                    ? $deadline->verification_status->value
                    : $deadline->verification_status,
            ],
            'matters' => Matter::forChamber((int) app('current_chamber_id'))
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function update(Request $request, LegalDeadline $deadline): RedirectResponse
    {
        $deadline->update($this->validated($request, partial: true));

        return redirect()->route('deadlines.index')->with('success', 'Deadline updated.');
    }

    public function destroy(LegalDeadline $deadline): RedirectResponse
    {
        $deadline->delete();

        return redirect()->route('deadlines.index')->with('success', 'Deadline removed.');
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'matter_id' => ['nullable', 'exists:matters,id'],
            'title' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => [$required, 'date'],
            'deadline_type' => ['nullable', 'string', 'max:100'],
            'verification_status' => ['nullable', Rule::in(['unverified', 'verified', 'disputed'])],
            'status' => ['nullable', Rule::in(['pending', 'met', 'missed', 'cancelled'])],
        ]);
    }
}
