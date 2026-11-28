<?php

namespace App\Models;

use App\Domain\Document\Enums\DocumentScanStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'document_id',
        'version_number',
        'file_path',
        'mime_type',
        'file_size',
        'original_filename',
        'scan_status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scan_status' => DocumentScanStatus::class,
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}