<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@advocatesuite.test'],
            [
                'name' => 'Platform Admin',
                'password' => 'Password@123',
                'designation' => 'Platform Administrator',
                'status' => 'active',
                'is_platform_admin' => true,
                'current_chamber_id' => null,
            ],
        );

        if (! $admin->is_platform_admin) {
            $admin->forceFill(['is_platform_admin' => true])->save();
        }
    }
}