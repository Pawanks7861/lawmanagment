<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local/dev demo dataset (Kumar & Associates, sample finance).
 * Never runs when APP_ENV=production.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'DevelopmentSeeder is blocked in production. Use ProductionSeeder and platform:bootstrap-admin.'
            );
        }

        $this->call([
            DemoSeeder::class,
            FinanceDemoSeeder::class,
        ]);
    }
}
