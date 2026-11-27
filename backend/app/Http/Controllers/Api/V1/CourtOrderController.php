<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourtOrder;
use App\Services\DocumentStorageService;
use App\Support\DocumentUploadRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourtOrderController extends Controller
{
    public function __construct(private readonly DocumentStorageService $storage) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CourtOrder::class);

        $orders = CourtOrder::query()
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('hearing_id'), fn ($q) => $q->where('hearing_id', $request->integer('hearing_id')))
            ->orderByDesc('order_date')
            ->paginate(30);

        return response()->json(['data' => $orders]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', CourtOrder::class);

        $validated = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'hearing_id' => ['nullable', 'integer', 'exists:hearings,id'],
            'order_number' => ['nullable', 'string', 'max:100'],
            'order_date' => ['nullable', 'date'],
            'summary' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        $data = $validated;
        unset($data['file']);

        if ($request->hasFile('file')) {
            $stored = $this->storage->storeForChamber(
                (int) app('current_chamber_id'),
                $request->file('file'),
                'court-orders'
            );
            $data['file_path'] = $stored['path'];
        }

        $order = CourtOrder::create(array_merge($data, [
            'chamber_id' => app('current_chamber_id'),
        ]));

        return response()->json(['data' => $order], 201);
    }

    public function show(CourtOrder $courtOrder): JsonResponse
    {
        $this->authorize('view', $courtOrder);

        return response()->json(['data' => $courtOrder]);
    }

    public function update(Request $request, CourtOrder $courtOrder): JsonResponse
    {
        $this->authorize('update', $courtOrder);

        $validated = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'hearing_id' => ['nullable', 'integer', 'exists:hearings,id'],
            'order_number' => ['nullable', 'string', 'max:100'],
            'order_date' => ['nullable', 'date'],
            'summary' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        $data = $validated;
        unset($data['file']);

        if ($request->hasFile('file')) {
            $stored = $this->storage->storeForChamber(
                $courtOrder->chamber_id,
                $request->file('file'),
                'court-orders'
            );
            $data['file_path'] = $stored['path'];
        }

        $courtOrder->update($data);

        return response()->json(['data' => $courtOrder->fresh()]);
    }

    public function destroy(CourtOrder $courtOrder): JsonResponse
    {
        $this->authorize('delete', $courtOrder);
        $courtOrder->delete();

        return response()->json(['message' => 'Court order archived.']);
    }
}