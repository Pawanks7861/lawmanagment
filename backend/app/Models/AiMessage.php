<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiMessage extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id', 'conversation_id', 'role', 'content', 'sources', 'usage', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'usage' => 'array',
            'metadata' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
