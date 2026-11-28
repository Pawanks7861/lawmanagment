<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe system seed + chamber owner bootstrap (from .env).
 * Idempotent: safe to re-run. No demo clients/matters/hearings.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SystemSettingsSeeder::class,
            ChamberOwnerSeeder::class,
        ]);

        $this->command?->info('Production system seed complete (roles + chamber owner).');
    }
}
