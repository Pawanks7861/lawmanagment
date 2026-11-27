<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CauseList extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'court_id',
        'advocate_id',
        'list_date',
        'source',
        'source_type',
        'verified',
        'verified_at',
        'notes',
        'import_key',
    ];

    protected function casts(): array
    {
        return [
            'list_date' => 'date',
            'verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function advocate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advocate_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CauseListEntry::class);
    }
}