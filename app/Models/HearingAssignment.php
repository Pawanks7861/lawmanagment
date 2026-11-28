<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HearingAssignment extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'hearing_id',
        'user_id',
        'role',
    ];

    public function hearing(): BelongsTo
    {
        return $this->belongsTo(Hearing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}