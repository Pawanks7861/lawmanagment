<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiResearchSource extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id', 'source_type', 'title', 'citation', 'court',
        'decision_or_publication_date', 'jurisdiction', 'statute_code', 'version_label',
        'document_id', 'external_url', 'body_text', 'is_active', 'metadata', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'decision_or_publication_date' => 'date',
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
