<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FinancialAdjustmentResource;
use App\Models\ActivityLog;
use App\Models\FinancialAdjustment;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FinancialAdjustmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = FinancialAdjustment::query()
            ->when($request->filled('adjustable_type'), fn ($q) => $q->where('adjustable_type', $request->string('adjustable_type')))
            ->when($request->filled('adjustable_id'), fn ($q) => $q->where('adjustable_id', $request->integer('adjustable_id')))
            ->orderByDesc('created_at');

        return FinancialAdjustmentResource::collection($query->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'adjustable_type' => ['required', 'string', Rule::in([Invoice::class])],
            'adjustable_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'adjustment_type' => ['required', Rule::in(FinancialAdjustment::TYPES)],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $adjustment = FinancialAdjustment::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::create([
            'chamber_id' => app('current_chamber_id'),
            'log_name' => 'financial_adjustment',
            'description' => "Financial {$data['adjustment_type']} recorded",
            'subject_type' => FinancialAdjustment::class,
            'subject_id' => $adjustment->id,
            'causer_type' => $request->user()::class,
            'causer_id' => $request->user()->id,
            'properties' => $data,
        ]);

        return response()->json(['data' => FinancialAdjustmentResource::make($adjustment)], 201);
    }

    public function show(FinancialAdjustment $financialAdjustment): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return response()->json(['data' => FinancialAdjustmentResource::make($financialAdjustment)]);
    }
}