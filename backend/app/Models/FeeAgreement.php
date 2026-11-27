<?php

namespace App\Models;

use App\Domain\Finance\Enums\FeeAgreementStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeAgreement extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'fee_agreements';

    public const TYPES = [
        'per_hearing',
        'fixed',
        'milestone',
        'retainer',
        'time_based',
        'consultation',
    ];

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'title',
        'agreement_type',
        'amount',
        'currency',
        'terms',
        'effective_from',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_from' => 'date',
            'status' => FeeAgreementStatus::class,
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function feeEntries(): HasMany
    {
        return $this->hasMany(FeeEntry::class);
    }
}