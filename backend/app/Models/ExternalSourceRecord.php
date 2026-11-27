<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExternalSourceRecord extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $table = 'external_source_records';

    protected $fillable = [
        'chamber_id',
        'integration_connection_id',
        'external_id',
        'record_type',
        'local_type',
        'local_id',
        'payload',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'integration_connection_id');
    }

    public function local(): MorphTo
    {
        return $this->morphTo();
    }
}
