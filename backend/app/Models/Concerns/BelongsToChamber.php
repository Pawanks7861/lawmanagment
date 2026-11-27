<?php

namespace App\Models\Concerns;

use App\Models\Chamber;
use App\Models\Scopes\ChamberScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToChamber
{
    public static function bootBelongsToChamber(): void
    {
        static::addGlobalScope(new ChamberScope);

        static::creating(function ($model): void {
            if (! $model->chamber_id) {
                $chamberId = app()->bound('current_chamber_id')
                    ? app('current_chamber_id')
                    : auth()->user()?->current_chamber_id;

                if ($chamberId) {
                    $model->chamber_id = $chamberId;
                }
            }
        });
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    public function scopeForChamber($query, int $chamberId)
    {
        return $query->where($this->getTable().'.chamber_id', $chamberId);
    }
}