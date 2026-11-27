<?php

namespace App\Models;

use App\Domain\Portal\Enums\ClientUpdateStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientUpdate extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'client_id',
        'matter_id',
        'title',
        'summary',
        'visible_to_client',
        'created_by',
        'approved_at',
        'approved_by',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'visible_to_client' => 'boolean',
            'approved_at' => 'datetime',
            'status' => ClientUpdateStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}