<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDocumentChunk extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id', 'document_id', 'document_version_id', 'chunk_index',
        'page_number', 'location_label', 'content', 'content_hash',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
