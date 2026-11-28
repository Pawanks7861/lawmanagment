<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * @deprecated Use `php artisan platform:bootstrap-admin` instead.
 * Hardcoded demo platform admin credentials are intentionally not created.
 */
class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'PlatformAdminSeeder is blocked in production. Use: php artisan platform:bootstrap-admin'
            );
        }

        $this->command?->warn(
            'PlatformAdminSeeder no longer creates demo admins. Use: php artisan platform:bootstrap-admin'
        );
    }
}
