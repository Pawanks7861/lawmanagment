<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeEntryResource;
use App\Models\FeeEntry;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FeeEntryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = FeeEntry::query()
            ->with(['matter:id,title,matter_number', 'hearing:id,scheduled_at,hearing_type'])
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('hearing_id'), fn ($q) => $q->where('hearing_id', $request->integer('hearing_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->date('date_to')))
            ->orderByDesc('entry_date');

        return FeeEntryResource::collection($query->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'hearing_id' => ['nullable', 'integer', 'exists:hearings,id'],
            'fee_agreement_id' => ['nullable', 'integer', 'exists:fee_agreements,id'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'entry_date' => ['nullable', 'date'],
        ]);

        $entry = FeeEntry::create([
            ...$data,
            'entry_date' => $data['entry_date'] ?? now()->toDateString(),
            'recorded_by' => $request->user()->id,
        ]);

        return response()->json(['data' => FeeEntryResource::make($entry->load(['matter', 'hearing']))], 201);
    }

    public function show(FeeEntry $feeEntry): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return response()->json(['data' => FeeEntryResource::make($feeEntry->load(['matter', 'hearing']))]);
    }

    public function update(Request $request, FeeEntry $feeEntry): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'hearing_id' => ['nullable', 'integer', 'exists:hearings,id'],
            'fee_agreement_id' => ['nullable', 'integer', 'exists:fee_agreements,id'],
            'description' => ['sometimes', 'string', 'max:500'],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'entry_date' => ['nullable', 'date'],
        ]);

        $feeEntry->update($data);

        return response()->json(['data' => FeeEntryResource::make($feeEntry->fresh(['matter', 'hearing']))]);
    }

    public function destroy(FeeEntry $feeEntry): JsonResponse
    {
        $this->authorize('create', Invoice::class);
        $feeEntry->delete();

        return response()->json(['message' => 'Fee entry deleted.']);
    }
}