<?php

namespace App\Models;

use App\Domain\Matter\Enums\MatterStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Matter extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_number',
        'title',
        'client_id',
        'category_id',
        'description',
        'assigned_advocate_id',
        'opened_date',
        'priority',
        'stage',
        'status',
        'fee_arrangement',
        'confidentiality',
    ];

    protected function casts(): array
    {
        return [
            'opened_date' => 'date',
            'status' => MatterStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MatterCategory::class, 'category_id');
    }

    public function assignedAdvocate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_advocate_id');
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(MatterNote::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MatterAssignment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatterEvent::class);
    }

    public function courtCases(): HasMany
    {
        return $this->hasMany(CourtCase::class);
    }

    public function matterParties(): HasMany
    {
        return $this->hasMany(MatterParty::class);
    }
}