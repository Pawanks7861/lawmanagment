<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Default: production-safe roles + chamber owner (login-ready).
 * Full demo datasets only when SEED_DEMO=true outside production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProductionSeeder::class,
        ]);

        if (app()->environment('production')) {
            return;
        }

        $seedDemo = filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN);
        if ($seedDemo) {
            $this->call([
                DevelopmentSeeder::class,
            ]);
        }
    }
}
