<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageRecord extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id', 'user_id', 'feature', 'provider', 'model',
        'input_tokens', 'output_tokens', 'request_chars', 'success',
        'error_code', 'generation_request_id',
    ];

    protected function casts(): array
    {
        return ['success' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
