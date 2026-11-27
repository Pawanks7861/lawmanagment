<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalSyncRun extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $table = 'external_sync_runs';

    protected $fillable = [
        'chamber_id',
        'integration_connection_id',
        'court_case_id',
        'trigger',
        'status',
        'started_at',
        'finished_at',
        'summary',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'integration_connection_id');
    }

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(CourtSyncProposal::class, 'external_sync_run_id');
    }
}
