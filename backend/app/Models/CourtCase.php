<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
// Hearing and CourtCaseParty resolved in same namespace.
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourtCase extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'court_id',
        'case_number',
        'cnr_number',
        'title',
        'case_type',
        'status',
        'filing_date',
    ];

    protected function casts(): array
    {
        return [
            'filing_date' => 'date',
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class);
    }

    public function parties(): HasMany
    {
        return $this->hasMany(CourtCaseParty::class);
    }

    public function externalLinks(): HasMany
    {
        return $this->hasMany(CourtCaseExternalLink::class);
    }

    public function syncProposals(): HasMany
    {
        return $this->hasMany(CourtSyncProposal::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(ExternalSyncRun::class);
    }
}