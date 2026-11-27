<?php

namespace App\Models;

use App\Domain\Team\Enums\InvitationStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInvitation extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'client_id',
        'matter_ids',
        'email',
        'role',
        'token',
        'invited_by',
        'expires_at',
        'accepted_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'matter_ids' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'status' => InvitationStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}