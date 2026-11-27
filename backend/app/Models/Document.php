<?php

namespace App\Models;

use App\Domain\Document\Enums\DocumentScanStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'title',
        'description',
        'document_type',
        'category',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'scan_status',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'scan_status' => DocumentScanStatus::class,
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }
}