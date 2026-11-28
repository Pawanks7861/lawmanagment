<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMatterCategoryRequest;
use App\Http\Resources\MatterCategoryResource;
use App\Models\MatterCategory;
use App\Services\MatterCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class MatterCategoryController extends Controller
{
    public function __construct(private readonly MatterCategoryService $categoryService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $chamberId = app('current_chamber_id');
        $this->categoryService->ensureDefaults($chamberId);

        $categories = MatterCategory::forChamber($chamberId)
            ->when($request->boolean('active_only', true), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return MatterCategoryResource::collection($categories);
    }

    public function store(StoreMatterCategoryRequest $request): JsonResponse
    {
        $category = MatterCategory::create([
            'chamber_id' => app('current_chamber_id'),
            'name' => $request->string('name')->toString(),
            'slug' => $request->input('slug') ?? Str::slug($request->string('name')->toString()),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json(['data' => MatterCategoryResource::make($category)], 201);
    }
}