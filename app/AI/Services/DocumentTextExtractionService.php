<?php

namespace App\AI\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class DocumentTextExtractionService
{
    /**
     * @return array{text: string, method: string, page_map: list<array{page: int|null, label: string, extract: string}>, warnings: list<string>}
     */
    public function extract(Document $document): array
    {
        $path = $document->file_path;
        if (! $path || ! Storage::disk('private')->exists($path)) {
            throw ValidationException::withMessages([
                'document_id' => 'Source file is missing or inaccessible.',
            ]);
        }

        $bytes = Storage::disk('private')->get($path);
        $mime = strtolower((string) ($document->mime_type ?? ''));
        $name = strtolower((string) ($document->original_filename ?? $path));

        if (str_contains($mime, 'text/') || str_ends_with($name, '.txt')) {
            $text = $this->normalize((string) $bytes);

            return $this->pack($text, 'plain_text');
        }

        if (str_contains($mime, 'wordprocessingml') || str_ends_with($name, '.docx')) {
            $text = $this->extractDocx((string) $bytes);

            return $this->pack($text, 'docx_xml');
        }

        if (str_contains($mime, 'pdf') || str_ends_with($name, '.pdf')) {
            $text = $this->extractPdfTextRough((string) $bytes);
            if (trim($text) === '') {
                throw ValidationException::withMessages([
                    'document_id' => 'Could not extract text from this PDF. Scanned/image PDFs require configured OCR (not available).',
                ]);
            }

            return $this->pack($text, 'pdf_text_layer', [
                'PDF text extraction is best-effort from the text layer; page numbers may be unavailable.',
            ]);
        }

        // Court order inline summary / pasted text stored as pathless content is handled by callers.
        throw ValidationException::withMessages([
            'document_id' => 'Unsupported file type for AI text extraction. Use TXT, DOCX, or text-based PDF.',
        ]);
    }

    public function extractFromString(string $text, string $method = 'inline'): array
    {
        return $this->pack($this->normalize($text), $method);
    }

    /**
     * @param  list<string>  $warnings
     * @return array{text: string, method: string, page_map: list<array{page: int|null, label: string, extract: string}>, warnings: list<string>}
     */
    private function pack(string $text, string $method, array $warnings = []): array
    {
        if (trim($text) === '') {
            throw ValidationException::withMessages([
                'document_id' => 'No extractable text found in the source.',
            ]);
        }

        $chunks = [];
        $parts = preg_split('/\n{2,}/', $text) ?: [$text];
        foreach ($parts as $i => $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $chunks[] = [
                'page' => null,
                'label' => 'section_'.($i + 1),
                'extract' => mb_substr($part, 0, 800),
            ];
        }

        return [
            'text' => $text,
            'method' => $method,
            'page_map' => $chunks,
            'warnings' => $warnings,
        ];
    }

    private function extractDocx(string $bytes): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, $bytes);
        $zip = new ZipArchive;
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw ValidationException::withMessages(['document_id' => 'Invalid DOCX file.']);
        }
        $xml = $zip->getFromName('word/document.xml') ?: '';
        $zip->close();
        @unlink($tmp);

        $xml = preg_replace('/<\/w:p>/', "\n\n", $xml) ?? $xml;
        $text = strip_tags($xml);

        return $this->normalize(html_entity_decode($text));
    }

    private function extractPdfTextRough(string $bytes): string
    {
        // Best-effort extraction of literal strings from a text-layer PDF without external libs.
        $out = [];
        if (preg_match_all('/\((\\\\.|[^\\\\)]){1,400}\)/s', $bytes, $matches)) {
            foreach ($matches[0] as $raw) {
                $s = substr($raw, 1, -1);
                $s = str_replace(['\\n', '\\r', '\\t', '\\(', '\\)'], ["\n", '', "\t", '(', ')'], $s);
                $s = preg_replace('/\\\\[0-9]{3}/', '', $s) ?? $s;
                if (preg_match('/[A-Za-z0-9]{3,}/', $s)) {
                    $out[] = $s;
                }
            }
        }

        return $this->normalize(implode(' ', $out));
    }

    private function normalize(string $text): string
    {
        $text = str_replace("\0", '', $text);
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }
}
