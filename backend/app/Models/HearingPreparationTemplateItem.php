<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HearingPreparationTemplateItem extends Model
{
    protected $fillable = [
        'hearing_preparation_template_id',
        'title',
        'description',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HearingPreparationTemplate::class, 'hearing_preparation_template_id');
    }
}
