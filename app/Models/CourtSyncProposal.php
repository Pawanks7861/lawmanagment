<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtSyncProposal extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'court_case_id',
        'external_sync_run_id',
        'integration_connection_id',
        'field_key',
        'category',
        'existing_value',
        'proposed_value',
        'existing_payload',
        'proposed_payload',
        'status',
        'verification_status',
        'source_name',
        'retrieved_at',
        'source_record_at',
        'verification_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'existing_payload' => 'array',
            'proposed_payload' => 'array',
            'retrieved_at' => 'datetime',
            'source_record_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }

    public function syncRun(): BelongsTo
    {
        return $this->belongsTo(ExternalSyncRun::class, 'external_sync_run_id');
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'integration_connection_id');
    }
}
