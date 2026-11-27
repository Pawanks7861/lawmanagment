<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Document\Enums\PhysicalFileStatus;
use App\Domain\Document\Services\PhysicalFileTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Models\PhysicalFile;
use App\Models\PhysicalFileMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PhysicalFileController extends Controller
{
    public function __construct(private readonly PhysicalFileTransitionService $transitions) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PhysicalFile::class);

        $files = PhysicalFile::query()
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->orderBy('file_reference')
            ->paginate(30);

        return response()->json(['data' => $files]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', PhysicalFile::class);

        $validated = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'file_reference' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(PhysicalFileStatus::values())],
            'notes' => ['nullable', 'string'],
        ]);

        $file = PhysicalFile::create(array_merge($validated, [
            'chamber_id' => app('current_chamber_id'),
            'status' => $validated['status'] ?? PhysicalFileStatus::InOffice->value,
        ]));

        return response()->json(['data' => $file], 201);
    }

    public function show(PhysicalFile $physicalFile): JsonResponse
    {
        $this->authorize('view', $physicalFile);

        $physicalFile->load('movements.mover:id,name');

        return response()->json(['data' => $physicalFile]);
    }

    public function update(Request $request, PhysicalFile $physicalFile): JsonResponse
    {
        $this->authorize('update', $physicalFile);

        $validated = $request->validate([
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(PhysicalFileStatus::values())],
            'notes' => ['nullable', 'string'],
            'to_location' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['status'])) {
            $metadata = [];
            if (! empty($validated['to_location'])) {
                $metadata['to_location'] = $validated['to_location'];
            }

            $physicalFile = $this->transitions->transition(
                $physicalFile,
                PhysicalFileStatus::from($validated['status']),
                new TransitionContext(
                    userId: $request->user()->id,
                    source: 'api',
                    metadata: $metadata,
                )
            );
            unset($validated['status'], $validated['to_location']);
        }

        if ($validated !== []) {
            $physicalFile->update($validated);
        }

        return response()->json(['data' => $physicalFile->fresh()]);
    }

    public function storeMovement(Request $request, PhysicalFile $physicalFile): JsonResponse
    {
        $this->authorize('update', $physicalFile);

        $validated = $request->validate([
            'to_location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $movement = PhysicalFileMovement::create([
            'chamber_id' => $physicalFile->chamber_id,
            'physical_file_id' => $physicalFile->id,
            'from_location' => $physicalFile->location,
            'to_location' => $validated['to_location'],
            'moved_by' => $request->user()->id,
            'moved_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        $physicalFile->update(['location' => $validated['to_location']]);

        return response()->json(['data' => $movement->load('mover:id,name')], 201);
    }
}