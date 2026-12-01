<?php

namespace App\Http\Controllers;

use App\Domain\Document\Enums\GeneratedDocumentStatus;
use App\Domain\Document\Services\GeneratedDocumentTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Services\GenerateDocumentService;
use App\Support\DocumentCategories;
use App\Support\MatterAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GeneratedDocumentsController extends Controller
{
    public function __construct(
        private readonly GenerateDocumentService $generator,
        private readonly GeneratedDocumentTransitionService $transitions,
    ) {}

    public function index(): Response
    {
        $this->authorize('viewAny', DocumentTemplate::class);

        return Inertia::render('Documents/Generated', [
            'documents' => GeneratedDocument::forChamber((int) app('current_chamber_id'))
                ->with([
                    'matter:id,title,matter_number',
                    'template:id,name',
                ])
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'status', 'matter_id', 'document_template_id', 'created_at', 'updated_at']),
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
        ]);
    }

    public function show(GeneratedDocument $generatedDocument): Response
    {
        $this->authorize('viewAny', DocumentTemplate::class);
        $this->assertMatterAccess($generatedDocument);

        $generatedDocument->load([
            'matter:id,title,matter_number,client_id',
            'matter.client:id,name',
            'template:id,name,template_type',
            'generator:id,name',
        ]);

        $status = $generatedDocument->status instanceof \BackedEnum
            ? $generatedDocument->status->value
            : (string) $generatedDocument->status;

        return Inertia::render('Documents/GeneratedShow', [
            'document' => [
                'id' => $generatedDocument->id,
                'title' => $generatedDocument->title,
                'body' => $generatedDocument->body,
                'status' => $status,
                'matter' => $generatedDocument->matter?->only(['id', 'title', 'matter_number']),
                'template' => $generatedDocument->template?->only(['id', 'name', 'template_type']),
                'generator' => $generatedDocument->generator?->only(['id', 'name']),
                'created_at' => $generatedDocument->created_at,
                'updated_at' => $generatedDocument->updated_at,
            ],
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
            'can_edit' => $status === 'draft',
        ]);
    }

    public function update(Request $request, GeneratedDocument $generatedDocument): RedirectResponse
    {
        $this->authorize('viewAny', DocumentTemplate::class);
        $this->assertMatterAccess($generatedDocument);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string'],
            'status' => ['sometimes', Rule::in([
                'draft',
                'pending_review',
                'approved',
                'published',
                'archived',
            ])],
        ]);

        if (array_key_exists('title', $data) || array_key_exists('body', $data)) {
            $status = $generatedDocument->status instanceof GeneratedDocumentStatus
                ? $generatedDocument->status->value
                : (string) $generatedDocument->status;

            if ($status !== 'draft') {
                throw ValidationException::withMessages([
                    'body' => 'Only draft documents can be edited.',
                ]);
            }

            $this->generator->updateDraftContent(
                $generatedDocument,
                $data['title'] ?? $generatedDocument->title,
                $data['body'] ?? (string) $generatedDocument->body,
            );
        }

        if (array_key_exists('status', $data)) {
            $this->transitions->transition(
                $generatedDocument->fresh(),
                GeneratedDocumentStatus::from($data['status']),
                new TransitionContext(userId: $request->user()->id, source: 'generated_document.update')
            );
        }

        return redirect()->route('documents.generated.show', $generatedDocument)
            ->with('success', 'Draft updated.');
    }

    private function assertMatterAccess(GeneratedDocument $document): void
    {
        if (! $document->matter_id) {
            return;
        }

        $matter = $document->matter ?? $document->matter()->first();
        if ($matter) {
            abort_unless(MatterAccess::canViewMatter(request()->user(), $matter), 403);
        }
    }
}
