<?php

namespace App\Models;

use App\Domain\Auth\Enums\TwoFactorEnrollmentPhase;
use App\Domain\Auth\Enums\UserAccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'must_change_password',
        'designation',
        'phone',
        'avatar_path',
        'is_platform_admin',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
        'two_factor_failed_attempts',
        'two_factor_locked_until',
        'current_chamber_id',
        'status',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_platform_admin' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_locked_until' => 'datetime',
            'two_factor_failed_attempts' => 'integer',
            'status' => UserAccountStatus::class,
            'notification_preferences' => 'array',
        ];
    }

    public function wantsHearingReminders(): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) ($prefs['hearing_reminders'] ?? true);
    }

    public function enrollmentPhase(): TwoFactorEnrollmentPhase
    {
        if ($this->two_factor_confirmed_at !== null) {
            return TwoFactorEnrollmentPhase::Enabled;
        }

        if ($this->two_factor_secret !== null) {
            return TwoFactorEnrollmentPhase::PendingSetup;
        }

        return TwoFactorEnrollmentPhase::Disabled;
    }

    public function currentChamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class, 'current_chamber_id');
    }

    public function chambers(): BelongsToMany
    {
        return $this->belongsToMany(Chamber::class, 'chamber_members')
            ->withPivot(['designation', 'is_owner', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function chamberMemberships(): HasMany
    {
        return $this->hasMany(ChamberMember::class);
    }

    public function belongsToChamber(int $chamberId): bool
    {
        if ($this->is_platform_admin) {
            return true;
        }

        return $this->chamberMemberships()
            ->where('chamber_id', $chamberId)
            ->where('status', 'active')
            ->exists();
    }
}