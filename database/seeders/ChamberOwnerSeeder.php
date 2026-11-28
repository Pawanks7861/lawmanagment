<?php

namespace Database\Seeders;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Idempotent bootstrap: platform Super Admin + chamber owner (full system access).
 * Credentials from .env so live deploys can log in after migrate --seed.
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
        $name = (string) env('SEED_OWNER_NAME', 'Super Admin');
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

        $admin = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'designation' => 'Platform Super Admin',
                'status' => 'active',
                'is_platform_admin' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
                'current_chamber_id' => $chamber->id,
            ]
        );

        $admin->syncRoles(['platform_super_admin', 'chamber_owner']);

        $admin->forceFill([
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'is_platform_admin' => true,
            'designation' => 'Platform Super Admin',
        ])->save();

        ChamberMember::query()->updateOrCreate(
            [
                'chamber_id' => $chamber->id,
                'user_id' => $admin->id,
            ],
            [
                'designation' => 'Chamber Owner',
                'is_owner' => true,
                'status' => 'active',
                'joined_at' => now(),
            ]
        );

        $chamber->update(['primary_advocate_user_id' => $admin->id]);

        $this->command?->info("Super Admin ready: {$admin->email} (chamber: {$chamber->name})");
        $this->command?->warn('Change SEED_OWNER_PASSWORD after first login on production.');
    }
}
