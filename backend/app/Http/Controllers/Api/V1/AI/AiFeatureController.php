<?php

namespace App\Http\Controllers\Api\V1\AI;

use App\AI\Services\AIHearingPreparationService;
use App\AI\Services\AIProviderManager;
use App\AI\Services\CourtOrderSummaryService;
use App\AI\Services\LegalDocumentAnalysisService;
use App\AI\Services\LegalDraftingService;
use App\AI\Services\LegalResearchService;
use App\Http\Controllers\Controller;
use App\Http\Resources\GeneratedDocumentResource;
use App\Http\Resources\TaskResource;
use App\Models\AiResearchSource;
use App\Models\CourtOrder;
use App\Models\Document;
use App\Models\Hearing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiFeatureController extends Controller
{
    public function __construct(
        private readonly AIProviderManager $managers,
        private readonly CourtOrderSummaryService $orders,
        private readonly LegalDocumentAnalysisService $analysis,
        private readonly LegalDraftingService $drafting,
        private readonly LegalResearchService $research,
        private readonly AIHearingPreparationService $hearingAi,
    ) {}

    public function summarizeOrder(Request $request, CourtOrder $courtOrder): JsonResponse
    {
        $data = $request->validate([
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $row = $this->orders->summarize($request->user(), $courtOrder, $data['document_id'] ?? null, $data['idempotency_key'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $row, 'meta' => ['draft' => true, 'requires_review' => true]]);
    }

    public function analyzeDocument(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'analysis_type' => ['nullable', 'string', 'max:40'],
            'compare_document_ids' => ['nullable', 'array'],
            'compare_document_ids.*' => ['integer', 'exists:documents,id'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $row = $this->analysis->analyze(
                $request->user(),
                $document,
                $data['analysis_type'] ?? 'summary',
                $data['compare_document_ids'] ?? [],
                $data['idempotency_key'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $row, 'meta' => ['draft' => true, 'requires_review' => true]]);
    }

    public function draft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'document_template_id' => ['nullable', 'integer', 'exists:document_templates,id'],
            'document_type' => ['nullable', 'string', 'max:80'],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'document_ids' => ['nullable', 'array'],
            'document_ids.*' => ['integer', 'exists:documents,id'],
            'save_draft' => ['sometimes', 'boolean'],
            'title' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $result = $this->drafting->draft($request->user(), $data);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'generation' => $result['generation'],
                'draft' => $result['draft'] ? GeneratedDocumentResource::make($result['draft']) : null,
            ],
            'meta' => [
                'status' => 'draft',
                'auto_approved' => false,
                'auto_shared' => false,
                'disclaimer' => 'AI drafts require advocate review before approval or client sharing.',
            ],
        ], 201);
    }

    public function research(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:4000'],
            'jurisdiction' => ['nullable', 'string', 'max:80'],
            'source_ids' => ['nullable', 'array'],
            'source_ids.*' => ['integer'],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $row = $this->research->research($request->user(), $data);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $row,
            'meta' => [
                'comprehensive_database' => false,
                'note' => 'Research is limited to chamber-registered authorized sources.',
            ],
        ]);
    }

    public function researchSources(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayUseAi($request->user()), 403);
        $rows = AiResearchSource::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeResearchSource(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayManageAi($request->user()), 403);
        $data = $request->validate([
            'source_type' => ['required', 'in:judgment,statute,rule,tribunal,chamber_material,other'],
            'title' => ['required', 'string', 'max:255'],
            'citation' => ['nullable', 'string', 'max:255'],
            'court' => ['nullable', 'string', 'max:255'],
            'decision_or_publication_date' => ['nullable', 'date'],
            'jurisdiction' => ['nullable', 'string', 'max:80'],
            'statute_code' => ['nullable', 'string', 'max:120'],
            'version_label' => ['nullable', 'string', 'max:120'],
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'body_text' => ['nullable', 'string'],
        ]);

        $row = AiResearchSource::create([
            ...$data,
            'chamber_id' => app('current_chamber_id'),
            'created_by' => $request->user()->id,
            'is_active' => true,
        ]);

        return response()->json(['data' => $row], 201);
    }

    public function hearingBrief(Request $request, Hearing $hearing): JsonResponse
    {
        try {
            $row = $this->hearingAi->generateCaseBrief($request->user(), $hearing, $request->input('idempotency_key'));
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $row, 'meta' => ['draft' => true]]);
    }

    public function hearingChecklistSuggestions(Request $request, Hearing $hearing): JsonResponse
    {
        try {
            $row = $this->hearingAi->suggestChecklistItems($request->user(), $hearing);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $row, 'meta' => ['auto_applied' => false]]);
    }

    public function confirmHearingTask(Request $request, Hearing $hearing): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'source_extract' => ['nullable', 'string'],
            'confirm' => ['accepted'],
        ]);

        $task = $this->hearingAi->confirmSuggestedTask($request->user(), $hearing, $data);

        return response()->json([
            'data' => TaskResource::make($task),
            'meta' => ['deadline_verified' => false, 'note' => 'AI-suggested deadlines remain unverified.'],
        ], 201);
    }
}
