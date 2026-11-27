<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtCaseExternalLink extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'court_case_id',
        'integration_connection_id',
        'external_id',
        'external_case_number',
        'cnr_number',
        'court_name',
        'state',
        'district',
        'case_type',
        'case_year',
        'match_confidence',
        'link_metadata',
        'last_synced_at',
        'source_updated_at',
        'linked_by',
    ];

    protected function casts(): array
    {
        return [
            'link_metadata' => 'array',
            'last_synced_at' => 'datetime',
            'source_updated_at' => 'datetime',
            'case_year' => 'integer',
        ];
    }

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'integration_connection_id');
    }

    public function linkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }
}
