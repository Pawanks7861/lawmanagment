<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HearingPreparationTemplate extends Model
{
    use BelongsToChamber;

    protected $fillable = [
        'chamber_id',
        'name',
        'matter_category',
        'description',
        'is_active',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(HearingPreparationTemplateItem::class)->orderBy('sort_order');
    }
}
