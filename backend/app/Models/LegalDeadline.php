<?php

namespace App\Models;

use App\Domain\Deadline\Enums\DeadlineVerificationStatus;
use App\Domain\Deadline\Enums\LegalDeadlineStatus;
use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LegalDeadline extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'matter_id',
        'title',
        'description',
        'due_date',
        'deadline_type',
        'basis',
        'source',
        'verification_status',
        'status',
        'assigned_to',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'status' => LegalDeadlineStatus::class,
            'verification_status' => DeadlineVerificationStatus::class,
        ];
    }

    public function matter(): BelongsTo
    {
        return $this->belongsTo(Matter::class);
    }
}