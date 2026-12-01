<?php

namespace App\Http\Controllers;

use App\Jobs\ScanDocumentJob;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Matter;
use App\Services\DocumentMalwareService;
use App\Services\DocumentStorageService;
use App\Support\DocumentCategories;
use App\Support\DocumentUploadRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DocumentsController extends Controller
{
    public function __construct(
        private readonly DocumentStorageService $storage,
        private readonly DocumentMalwareService $malware,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Document::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Documents/Index', [
            'documents' => Document::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'document_type', 'category', 'matter_id', 'original_filename', 'scan_status', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Document::class);

        return Inertia::render('Documents/Create', [
            'matters' => Matter::forChamber((int) app('current_chamber_id'))
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
            'categories' => DocumentCategories::ALL,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Document::class);

        $validated = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', Rule::in(DocumentCategories::ALL)],
            'file' => ['required', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        $file = $request->file('file');
        $chamberId = (int) app('current_chamber_id');
        $stored = $this->storage->storeForChamber($chamberId, $file);
        $scanStatus = $this->malware->initialUploadStatus($chamberId);

        $document = Document::create([
            'chamber_id' => $chamberId,
            'matter_id' => $validated['matter_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'document_type' => $validated['category'],
            'file_path' => $stored['path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'scan_status' => $scanStatus,
            'uploaded_by' => $request->user()->id,
        ]);

        $version = DocumentVersion::create([
            'chamber_id' => $chamberId,
            'document_id' => $document->id,
            'version_number' => 1,
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'original_filename' => $stored['original_filename'],
            'scan_status' => $scanStatus,
            'created_by' => $request->user()->id,
        ]);

        ScanDocumentJob::dispatch($document->id, $version->id);

        return redirect()->route('documents.index')->with('success', 'Document uploaded.');
    }

    public function show(Document $document): Response
    {
        $this->authorize('view', $document);

        $document->load(['matter:id,title,matter_number']);

        return Inertia::render('Documents/Show', [
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'description' => $document->description,
                'original_filename' => $document->original_filename,
                'mime_type' => $document->mime_type,
                'file_size' => $document->file_size,
                'category' => $document->category,
                'document_type' => $document->document_type,
                'matter_id' => $document->matter_id,
                'matter' => $document->matter?->only(['id', 'title', 'matter_number']),
                'scan_status' => $document->scan_status instanceof \BackedEnum
                    ? $document->scan_status->value
                    : $document->scan_status,
                'created_at' => $document->created_at,
            ],
        ]);
    }

    public function edit(Document $document): Response
    {
        $this->authorize('update', $document);

        return Inertia::render('Documents/Edit', [
            'document' => $document->only(['id', 'title', 'description', 'category', 'matter_id']),
            'categories' => DocumentCategories::ALL,
            'matters' => Matter::forChamber((int) app('current_chamber_id'))
                ->orderByDesc('id')
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', Rule::in(DocumentCategories::ALL)],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
        ]);

        $document->update($validated);

        return redirect()->route('documents.show', $document)->with('success', 'Document updated.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);
        $document->delete();

        return redirect()->route('documents.index')->with('success', 'Document archived.');
    }
}
