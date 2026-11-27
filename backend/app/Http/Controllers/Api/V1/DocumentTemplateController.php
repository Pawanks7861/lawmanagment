<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentTemplateResource;
use App\Http\Resources\GeneratedDocumentResource;
use App\Models\DocumentTemplate;
use App\Models\Matter;
use App\Services\GenerateDocumentService;
use App\Support\MatterAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DocumentTemplateController extends Controller
{
    public function __construct(private readonly GenerateDocumentService $generator) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DocumentTemplate::class);

        return DocumentTemplateResource::collection(
            DocumentTemplate::query()->orderBy('name')->paginate(30)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', DocumentTemplate::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'template_type' => ['nullable', 'string', 'max:100'],
            'body' => ['required', 'string'],
            'variables' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $template = DocumentTemplate::create(array_merge($validated, [
            'chamber_id' => app('current_chamber_id'),
            'is_active' => $validated['is_active'] ?? true,
        ]));

        return response()->json(['data' => DocumentTemplateResource::make($template)], 201);
    }

    public function show(DocumentTemplate $documentTemplate): JsonResponse
    {
        $this->authorize('view', $documentTemplate);

        return response()->json(['data' => DocumentTemplateResource::make($documentTemplate)]);
    }

    public function update(Request $request, DocumentTemplate $documentTemplate): JsonResponse
    {
        $this->authorize('update', $documentTemplate);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'template_type' => ['nullable', 'string', 'max:100'],
            'body' => ['sometimes', 'string'],
            'variables' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $documentTemplate->update($validated);

        return response()->json(['data' => DocumentTemplateResource::make($documentTemplate->fresh())]);
    }

    public function destroy(DocumentTemplate $documentTemplate): JsonResponse
    {
        $this->authorize('delete', $documentTemplate);

        $documentTemplate->delete();

        return response()->json(['message' => 'Template removed.']);
    }

    public function preview(Request $request, DocumentTemplate $documentTemplate): JsonResponse
    {
        $this->authorize('view', $documentTemplate);

        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'overrides' => ['nullable', 'array'],
        ]);

        $matter = $this->authorizedMatter($request, (int) $validated['matter_id']);

        return response()->json([
            'data' => $this->generator->preview(
                $documentTemplate,
                $matter,
                $request->user(),
                $validated['overrides'] ?? [],
                isset($validated['court_case_id']) ? (int) $validated['court_case_id'] : null,
            ),
        ]);
    }

    public function generate(Request $request, DocumentTemplate $documentTemplate): JsonResponse
    {
        $this->authorize('view', $documentTemplate);

        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'overrides' => ['nullable', 'array'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $matter = $this->authorizedMatter($request, (int) $validated['matter_id']);

        $generated = $this->generator->saveDraft(
            $documentTemplate,
            $matter,
            $request->user(),
            $validated['overrides'] ?? [],
            $validated['title'] ?? null,
            isset($validated['court_case_id']) ? (int) $validated['court_case_id'] : null,
            $validated['idempotency_key'] ?? null,
        );

        return response()->json([
            'data' => GeneratedDocumentResource::make(
                $generated->load([
                    'matter:id,title,matter_number,client_id',
                    'matter.client:id,name',
                    'template:id,name',
                    'generator:id,name',
                ])
            ),
        ], 201);
    }

    private function authorizedMatter(Request $request, int $matterId): Matter
    {
        $matter = Matter::query()->findOrFail($matterId);
        abort_unless(Gate::forUser($request->user())->allows('view', $matter), 403);
        abort_unless(MatterAccess::canViewMatter($request->user(), $matter), 403);

        return $matter;
    }
}