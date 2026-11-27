<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToChamber;
    use HasFactory;

    protected $fillable = [
        'chamber_id',
        'client_id',
        'payment_number',
        'receipt_number',
        'amount',
        'unallocated_amount',
        'payment_date',
        'payment_method',
        'reference',
        'notes',
        'receipt_metadata',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'unallocated_amount' => 'decimal:2',
            'payment_date' => 'date',
            'receipt_metadata' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}