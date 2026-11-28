<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FinancialAdjustment extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $table = 'financial_adjustments';

    public const TYPES = ['credit', 'debit'];

    protected $fillable = [
        'chamber_id',
        'adjustable_type',
        'adjustable_id',
        'amount',
        'adjustment_type',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function adjustable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}