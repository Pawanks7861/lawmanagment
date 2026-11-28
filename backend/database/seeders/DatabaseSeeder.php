<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Default entry point is production-safe system seed + local chamber owner only.
 * Full demo datasets run only when SEED_DEMO=true outside production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProductionSeeder::class,
        ]);

        if (app()->environment('production')) {
            $this->command?->info('Skipped local/demo seeders (APP_ENV=production).');

            return;
        }

        $seedDemo = filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN);
        if ($seedDemo) {
            $this->call([
                DevelopmentSeeder::class,
            ]);

            return;
        }

        $this->call([
            LocalChamberOwnerSeeder::class,
        ]);
    }
}
