<?php

namespace App\Models;

use App\Domain\Hearing\Enums\HearingListingStatus;
use App\Domain\Hearing\Enums\HearingPreparationStatus;
use App\Domain\Hearing\Enums\HearingStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hearing extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'court_case_id',
        'court_id',
        'scheduled_at',
        'hearing_time',
        'approximate_time',
        'hearing_type',
        'status',
        'bench',
        'courtroom',
        'item_number',
        'purpose',
        'assigned_advocate_id',
        'supporting_advocate_id',
        'preparation_status',
        'preparation_confirmed_at',
        'preparation_confirmed_by',
        'listing_status',
        'notes',
        'case_brief',
        'remarks',
        'court_date_verified',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'preparation_confirmed_at' => 'datetime',
            'court_date_verified' => 'boolean',
            'metadata' => 'array',
            'status' => HearingStatus::class,
            'preparation_status' => HearingPreparationStatus::class,
            'listing_status' => HearingListingStatus::class,
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function assignedAdvocate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_advocate_id');
    }

    public function supportingAdvocate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supporting_advocate_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(HearingAssignment::class);
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(HearingOutcome::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(HearingHistory::class);
    }

    public function preparationItems(): HasMany
    {
        return $this->hasMany(HearingPreparationItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function preparationDocuments(): HasMany
    {
        return $this->hasMany(HearingPreparationDocument::class);
    }

    public function preparationConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparation_confirmed_by');
    }
}