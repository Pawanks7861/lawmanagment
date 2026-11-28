<?php

namespace App\Models;

use App\Domain\Document\Enums\PhysicalFileStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalFile extends Model
{
    use BelongsToChamber;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'file_reference',
        'location',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => PhysicalFileStatus::class,
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(PhysicalFileMovement::class);
    }
}