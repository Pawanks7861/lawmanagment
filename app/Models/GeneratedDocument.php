<?php

namespace App\Models;

use App\Domain\Document\Enums\GeneratedDocumentStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedDocument extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'document_template_id',
        'matter_id',
        'title',
        'status',
        'body',
        'file_path',
        'context',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'status' => GeneratedDocumentStatus::class,
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}