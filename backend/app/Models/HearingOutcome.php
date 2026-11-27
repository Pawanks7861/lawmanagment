<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HearingOutcome extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'hearing_id',
        'outcome',
        'summary',
        'next_hearing_date',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'next_hearing_date' => 'date',
        ];
    }

    public function hearing(): BelongsTo
    {
        return $this->belongsTo(Hearing::class);
    }
}