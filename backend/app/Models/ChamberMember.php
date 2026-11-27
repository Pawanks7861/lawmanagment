<?php

namespace App\Models;

use App\Domain\Team\Enums\ChamberMemberStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChamberMember extends Model
{
    use HasFactory;

    protected $table = 'chamber_members';

    protected $fillable = [
        'chamber_id',
        'user_id',
        'designation',
        'is_owner',
        'status',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'joined_at' => 'datetime',
            'status' => ChamberMemberStatus::class,
        ];
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}