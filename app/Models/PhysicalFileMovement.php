<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalFileMovement extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'physical_file_id',
        'from_location',
        'to_location',
        'moved_by',
        'moved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    public function physicalFile(): BelongsTo
    {
        return $this->belongsTo(PhysicalFile::class);
    }

    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}