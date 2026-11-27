<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use BelongsToChamber;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'chamber_id',
        'client_number',
        'client_type',
        'name',
        'contact_person',
        'mobile',
        'alt_mobile',
        'email',
        'address',
        'city',
        'state',
        'district',
        'pin_code',
        'country',
        'preferred_language',
        'identification_details',
        'notes',
        'onboarding_status',
        'assigned_advocate_id',
        'portal_user_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'identification_details' => 'array',
        ];
    }

    public function assignedAdvocate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_advocate_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function matters(): HasMany
    {
        return $this->hasMany(Matter::class);
    }
}