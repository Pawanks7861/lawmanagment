<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    public function storeForChamber(int $chamberId, UploadedFile $file, string $subdir = 'documents'): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = "chambers/{$chamberId}/{$subdir}/{$filename}";

        Storage::disk('private')->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );

        return [
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
            'original_filename' => $file->getClientOriginalName(),
        ];
    }

    public function streamDownload(string $path, ?string $downloadName = null): StreamedResponse
    {
        if (! Storage::disk('private')->exists($path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('private')->download($path, $downloadName);
    }

    public function previewMeta(string $path): array
    {
        return [
            'exists' => Storage::disk('private')->exists($path),
            'size' => Storage::disk('private')->exists($path)
                ? Storage::disk('private')->size($path)
                : null,
            'last_modified' => Storage::disk('private')->exists($path)
                ? Storage::disk('private')->lastModified($path)
                : null,
            'disk' => 'private',
            'public_url' => null,
        ];
    }
}