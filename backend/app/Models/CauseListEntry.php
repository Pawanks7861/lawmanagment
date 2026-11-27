<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CauseListEntry extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'cause_list_id',
        'court_case_id',
        'case_number',
        'cnr_number',
        'advocate_id',
        'serial_number',
        'item_number',
        'remarks',
        'match_status',
        'matched_at',
    ];

    protected function casts(): array
    {
        return [
            'matched_at' => 'datetime',
        ];
    }

    public function causeList(): BelongsTo
    {
        return $this->belongsTo(CauseList::class);
    }

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }
}