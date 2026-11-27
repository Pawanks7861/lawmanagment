<?php

namespace App\AI\Services;

use App\Models\AiDocumentChunk;
use App\Models\Document;
use App\Models\User;
use App\Support\DocumentScanStatus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AuthorizedDocumentRetrievalService
{
    public function __construct(private readonly DocumentTextExtractionService $extractor) {}

    public function assertReadable(User $user, Document $document): void
    {
        if (! Gate::forUser($user)->allows('download', $document) && ! Gate::forUser($user)->allows('view', $document)) {
            abort(403, 'Not authorized to access this document for AI processing.');
        }

        $scan = $document->scan_status instanceof \BackedEnum
            ? $document->scan_status->value
            : (string) $document->scan_status;

        if (in_array($scan, [DocumentScanStatus::INFECTED, 'quarantined'], true)) {
            throw ValidationException::withMessages([
                'document_id' => 'Quarantined or infected documents cannot be processed by AI.',
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function indexDocument(User $user, Document $document, int $maxChars): array
    {
        $this->assertReadable($user, $document);
        $extracted = $this->extractor->extract($document);
        $text = mb_substr($extracted['text'], 0, $maxChars);

        AiDocumentChunk::query()
            ->where('document_id', $document->id)
            ->delete();

        $chunks = [];
        $size = 1200;
        $parts = str_split($text, $size) ?: [];
        foreach ($parts as $i => $part) {
            $row = AiDocumentChunk::create([
                'chamber_id' => $document->chamber_id,
                'document_id' => $document->id,
                'document_version_id' => null,
                'chunk_index' => $i,
                'page_number' => null,
                'location_label' => 'chunk_'.($i + 1),
                'content' => $part,
                'content_hash' => hash('sha256', $part),
            ]);
            $chunks[] = $this->chunkToSource($row, $document);
        }

        return $chunks;
    }

    /**
     * @param  list<int>  $documentIds
     * @return list<array<string, mixed>>
     */
    public function retrieveRelevant(User $user, array $documentIds, string $query, int $limit = 8): array
    {
        $docs = Document::query()->whereIn('id', $documentIds)->get();
        $sources = [];
        foreach ($docs as $document) {
            $this->assertReadable($user, $document);
            $existing = AiDocumentChunk::query()->where('document_id', $document->id)->count();
            if ($existing === 0) {
                $this->indexDocument($user, $document, 60000);
            }
            $chunks = AiDocumentChunk::query()
                ->where('document_id', $document->id)
                ->where('content', 'like', '%'.addcslashes(mb_substr($query, 0, 80), '%_').'%')
                ->orderBy('chunk_index')
                ->limit($limit)
                ->get();
            if ($chunks->isEmpty()) {
                $chunks = AiDocumentChunk::query()
                    ->where('document_id', $document->id)
                    ->orderBy('chunk_index')
                    ->limit(min(3, $limit))
                    ->get();
            }
            foreach ($chunks as $chunk) {
                $sources[] = $this->chunkToSource($chunk, $document);
            }
        }

        return array_slice($sources, 0, $limit);
    }

    /**
     * @return array<string, mixed>
     */
    private function chunkToSource(AiDocumentChunk $chunk, Document $document): array
    {
        return [
            'source_id' => 'doc:'.$document->id.':chunk:'.$chunk->chunk_index,
            'document_id' => $document->id,
            'document_title' => $document->title,
            'label' => $document->title.' / '.$chunk->location_label,
            'page_number' => $chunk->page_number,
            'location_label' => $chunk->location_label,
            'extract' => mb_substr($chunk->content, 0, 500),
            'verified' => true,
        ];
    }

    /**
     * Drop source refs that were not in the authorized hint set (anti-hallucination for IDs).
     *
     * @param  list<array<string, mixed>>  $authorized
     * @param  list<array<string, mixed>>  $returned
     * @return list<array<string, mixed>>
     */
    public function validateSources(array $authorized, array $returned): array
    {
        $allowed = collect($authorized)->pluck('source_id')->filter()->all();
        if ($allowed === []) {
            return $authorized;
        }

        $valid = [];
        foreach ($returned as $src) {
            $id = $src['source_id'] ?? null;
            if ($id && in_array($id, $allowed, true)) {
                $valid[] = $src;
            }
        }

        return $valid !== [] ? $valid : $authorized;
    }
}
