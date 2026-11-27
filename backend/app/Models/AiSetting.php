<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSetting extends Model
{
    use BelongsToChamber;

    protected $table = 'ai_settings';

    protected $fillable = [
        'chamber_id', 'enabled', 'provider', 'model', 'credentials', 'features',
        'monthly_request_limit', 'per_user_monthly_limit', 'max_input_chars', 'max_output_chars',
        'data_processing_acknowledged', 'data_processing_acknowledged_at', 'updated_by',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'credentials' => 'encrypted:array',
            'features' => 'array',
            'data_processing_acknowledged' => 'boolean',
            'data_processing_acknowledged_at' => 'datetime',
            'monthly_request_limit' => 'integer',
            'per_user_monthly_limit' => 'integer',
            'max_input_chars' => 'integer',
            'max_output_chars' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function featureEnabled(string $feature): bool
    {
        if (! $this->enabled) {
            return false;
        }
        $features = $this->features ?? [];
        if ($features === [] || $features === null) {
            return true;
        }

        return (bool) ($features[$feature] ?? false);
    }
}
