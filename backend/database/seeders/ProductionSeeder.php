<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe system seed only — no chambers, clients, cases, or demo users.
 * Idempotent: safe to re-run.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SystemSettingsSeeder::class,
        ]);

        $this->command?->info('Production system seed complete.');
        $this->command?->warn('Create the initial Platform Super Admin with: php artisan platform:bootstrap-admin');
    }
}
