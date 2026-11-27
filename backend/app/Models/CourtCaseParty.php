<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtCaseParty extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'court_case_id',
        'party_id',
        'party_name',
        'side',
        'advocate_name',
        'notes',
    ];

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
