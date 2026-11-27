<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Court extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'name',
        'court_type',
        'city',
        'state',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function courtCases(): HasMany
    {
        return $this->hasMany(CourtCase::class);
    }
}