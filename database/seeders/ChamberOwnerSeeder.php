<?php

namespace Database\Seeders;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Idempotent chamber + chamber-owner bootstrap for local and production.
 * Credentials come from .env so live deploys can log in after migrate --seed.
 *
 * SEED_OWNER_EMAIL / SEED_OWNER_PASSWORD / SEED_OWNER_NAME
 * SEED_CHAMBER_NAME / SEED_CHAMBER_SLUG
 */
class ChamberOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('SEED_OWNER_EMAIL', 'admin@advocatesuite.local');
        $password = (string) env('SEED_OWNER_PASSWORD', 'Password@123');
        $name = (string) env('SEED_OWNER_NAME', 'Chamber Admin');
        $chamberName = (string) env('SEED_CHAMBER_NAME', 'Default Chamber');
        $slug = (string) env('SEED_CHAMBER_SLUG', Str::slug($chamberName) ?: 'default-chamber');

        if ($email === '' || $password === '') {
            $this->command?->warn('ChamberOwnerSeeder skipped: SEED_OWNER_EMAIL / SEED_OWNER_PASSWORD required.');

            return;
        }

        $chamber = Chamber::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $chamberName,
                'country' => 'India',
                'is_active' => true,
            ]
        );

        $owner = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'designation' => 'Chamber Owner',
                'status' => 'active',
                'is_platform_admin' => false,
                'must_change_password' => false,
                'email_verified_at' => now(),
                'current_chamber_id' => $chamber->id,
            ]
        );

        if (! $owner->hasRole('chamber_owner')) {
            $owner->assignRole('chamber_owner');
        }

        $owner->forceFill([
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'is_platform_admin' => false,
        ])->save();

        ChamberMember::query()->updateOrCreate(
            [
                'chamber_id' => $chamber->id,
                'user_id' => $owner->id,
            ],
            [
                'designation' => 'Chamber Owner',
                'is_owner' => true,
                'status' => 'active',
                'joined_at' => now(),
            ]
        );

        $chamber->update(['primary_advocate_user_id' => $owner->id]);

        $this->command?->info("Chamber owner ready: {$owner->email} (chamber: {$chamber->name})");
        $this->command?->warn('Change SEED_OWNER_PASSWORD after first login on production.');
    }
}
