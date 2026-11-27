<?php

namespace App\Models;

use App\Domain\Integration\Enums\IntegrationConnectionStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegrationConnection extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $table = 'integration_connections';

    protected $fillable = [
        'chamber_id',
        'provider',
        'provider_type',
        'name',
        'credentials',
        'settings',
        'status',
        'last_tested_at',
        'last_synced_at',
        'last_error',
        'auto_sync_enabled',
        'sync_interval_minutes',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'last_tested_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'auto_sync_enabled' => 'boolean',
            'sync_interval_minutes' => 'integer',
        ];
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(ExternalSyncRun::class);
    }

    public function externalLinks(): HasMany
    {
        return $this->hasMany(CourtCaseExternalLink::class);
    }

    public function statusEnum(): IntegrationConnectionStatus
    {
        $raw = $this->status;

        if ($raw instanceof IntegrationConnectionStatus) {
            return $raw;
        }

        return IntegrationConnectionStatus::fromStorage((string) $raw);
    }
}
