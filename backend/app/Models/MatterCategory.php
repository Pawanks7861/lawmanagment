<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatterCategory extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function matters(): HasMany
    {
        return $this->hasMany(Matter::class, 'category_id');
    }
}