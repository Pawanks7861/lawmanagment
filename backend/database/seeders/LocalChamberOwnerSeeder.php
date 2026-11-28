<?php

namespace Database\Seeders;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local-only minimal seed: one active chamber + one chamber owner.
 * No clients, matters, hearings, invoices, or other demo business data.
 */
class LocalChamberOwnerSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'LocalChamberOwnerSeeder is blocked in production. Use platform:bootstrap-admin and platform:provision-chamber.'
            );
        }

        $chamber = Chamber::query()->firstOrCreate(
            ['slug' => 'default-chamber'],
            [
                'name' => 'Default Chamber',
                'country' => 'India',
                'is_active' => true,
            ]
        );

        $owner = User::query()->firstOrCreate(
            ['email' => 'admin@advocatesuite.local'],
            [
                'name' => 'Chamber Admin',
                'password' => 'Password@123',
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
        ])->save();

        ChamberMember::query()->firstOrCreate(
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

        $this->command?->info("Chamber owner ready: {$owner->email}");
    }
}
