<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AiGenerationRequest extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id', 'user_id', 'feature', 'status', 'subject_type', 'subject_id',
        'matter_id', 'document_id', 'conversation_id', 'input_meta', 'output_text',
        'output_structured', 'sources', 'provider', 'model', 'error_message',
        'input_tokens', 'output_tokens', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'input_meta' => 'array',
            'output_structured' => 'array',
            'sources' => 'array',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
