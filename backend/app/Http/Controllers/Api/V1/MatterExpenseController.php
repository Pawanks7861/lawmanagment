<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatterExpenseResource;
use App\Models\Invoice;
use App\Models\MatterExpense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MatterExpenseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = MatterExpense::query()
            ->with('matter:id,title,matter_number')
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('billable'), fn ($q) => $q->where('billable', $request->boolean('billable')))
            ->orderByDesc('expense_date');

        return MatterExpenseResource::collection($query->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'billable' => ['nullable', 'boolean'],
        ]);

        $expense = MatterExpense::create([
            ...$data,
            'expense_date' => $data['expense_date'] ?? now()->toDateString(),
            'billable' => $data['billable'] ?? true,
            'recorded_by' => $request->user()->id,
        ]);

        return response()->json(['data' => MatterExpenseResource::make($expense->load('matter'))], 201);
    }

    public function show(MatterExpense $matterExpense): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return response()->json(['data' => MatterExpenseResource::make($matterExpense->load('matter'))]);
    }

    public function update(Request $request, MatterExpense $matterExpense): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'description' => ['sometimes', 'string', 'max:500'],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'expense_date' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'billable' => ['nullable', 'boolean'],
        ]);

        $matterExpense->update($data);

        return response()->json(['data' => MatterExpenseResource::make($matterExpense->fresh('matter'))]);
    }

    public function destroy(MatterExpense $matterExpense): JsonResponse
    {
        $this->authorize('create', Invoice::class);
        $matterExpense->delete();

        return response()->json(['message' => 'Expense deleted.']);
    }
}