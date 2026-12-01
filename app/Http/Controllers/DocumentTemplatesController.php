<?php

namespace App\Http\Controllers;

use App\Models\DocumentTemplate;
use App\Models\Matter;
use App\Services\GenerateDocumentService;
use App\Support\DocumentCategories;
use App\Support\MatterAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTemplatesController extends Controller
{
    public const PLACEHOLDERS = [
        'client_name',
        'matter_number',
        'case_number',
        'court_name',
        'opposing_party',
        'advocate_name',
        'document_date',
    ];

    public function __construct(private readonly GenerateDocumentService $generator) {}

    public function index(): Response
    {
        $this->authorize('viewAny', DocumentTemplate::class);

        return Inertia::render('Documents/Templates', [
            'templates' => DocumentTemplate::forChamber((int) app('current_chamber_id'))
                ->latest()
                ->limit(100)
                ->get(['id', 'name', 'template_type', 'is_active', 'updated_at']),
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', DocumentTemplate::class);

        return Inertia::render('Documents/TemplateCreate', [
            'placeholders' => self::PLACEHOLDERS,
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DocumentTemplate::class);

        $data = $this->validated($request);

        $template = DocumentTemplate::create(array_merge($data, [
            'chamber_id' => (int) app('current_chamber_id'),
            'is_active' => $data['is_active'] ?? true,
        ]));

        return redirect()->route('documents.templates.show', $template)
            ->with('success', 'Template created.');
    }

    public function show(Request $request, DocumentTemplate $documentTemplate): Response
    {
        $this->authorize('view', $documentTemplate);

        return Inertia::render('Documents/TemplateShow', [
            'template' => $this->templatePayload($documentTemplate),
            'matters' => $this->matterOptions(),
            'placeholders' => self::PLACEHOLDERS,
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
            'preview' => null,
            'selected_matter_id' => $request->integer('matter_id') ?: null,
            'selected_court_case_id' => $request->integer('court_case_id') ?: null,
            'court_cases' => [],
        ]);
    }

    public function edit(DocumentTemplate $documentTemplate): Response
    {
        $this->authorize('update', $documentTemplate);

        return Inertia::render('Documents/TemplateEdit', [
            'template' => $this->templatePayload($documentTemplate),
            'placeholders' => self::PLACEHOLDERS,
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
        ]);
    }

    public function update(Request $request, DocumentTemplate $documentTemplate): RedirectResponse
    {
        $this->authorize('update', $documentTemplate);

        $documentTemplate->update($this->validated($request, partial: true));

        return redirect()->route('documents.templates.show', $documentTemplate)
            ->with('success', 'Template updated.');
    }

    public function destroy(DocumentTemplate $documentTemplate): RedirectResponse
    {
        $this->authorize('delete', $documentTemplate);
        $documentTemplate->delete();

        return redirect()->route('documents.templates')->with('success', 'Template removed.');
    }

    public function preview(Request $request, DocumentTemplate $documentTemplate): Response
    {
        $this->authorize('view', $documentTemplate);

        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
        ]);

        $matter = $this->authorizedMatter($request, (int) $validated['matter_id']);
        $courtCaseId = isset($validated['court_case_id']) ? (int) $validated['court_case_id'] : null;

        $preview = $this->generator->preview(
            $documentTemplate,
            $matter,
            $request->user(),
            [],
            $courtCaseId,
        );

        return Inertia::render('Documents/TemplateShow', [
            'template' => $this->templatePayload($documentTemplate),
            'matters' => $this->matterOptions(),
            'placeholders' => self::PLACEHOLDERS,
            'disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
            'preview' => $preview,
            'selected_matter_id' => $matter->id,
            'selected_court_case_id' => $preview['selected_court_case_id'] ?? $courtCaseId,
            'court_cases' => $preview['court_cases'] ?? [],
        ]);
    }

    public function generate(Request $request, DocumentTemplate $documentTemplate): RedirectResponse
    {
        $this->authorize('view', $documentTemplate);

        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'court_case_id' => ['nullable', 'integer', 'exists:court_cases,id'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $matter = $this->authorizedMatter($request, (int) $validated['matter_id']);

        $generated = $this->generator->saveDraft(
            $documentTemplate,
            $matter,
            $request->user(),
            [],
            $validated['title'] ?? null,
            isset($validated['court_case_id']) ? (int) $validated['court_case_id'] : null,
        );

        return redirect()->route('documents.generated.show', $generated)
            ->with('success', 'Draft generated. Review before using.');
    }

    private function templatePayload(DocumentTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'template_type' => $template->template_type,
            'body' => $template->body,
            'variables' => $template->variables ?? [],
            'is_active' => (bool) $template->is_active,
            'updated_at' => $template->updated_at,
        ];
    }

    private function matterOptions()
    {
        return Matter::forChamber((int) app('current_chamber_id'))
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'title', 'matter_number']);
    }

    private function authorizedMatter(Request $request, int $matterId): Matter
    {
        $matter = Matter::query()->findOrFail($matterId);
        abort_unless(Gate::forUser($request->user())->allows('view', $matter), 403);
        abort_unless(MatterAccess::canViewMatter($request->user(), $matter), 403);

        return $matter;
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        $data = $request->validate([
            'name' => [$required, 'string', 'max:255'],
            'template_type' => ['nullable', 'string', 'max:100'],
            'body' => [$required, 'string'],
            'variables' => ['nullable', 'array'],
            'variables.*' => ['string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        return $data;
    }
}
