<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Non-demo system readiness (directories / markers). No business records.
 */
class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $paths = [
            storage_path('app/private'),
            storage_path('app/private/quarantine'),
            storage_path('app/backups/database'),
            storage_path('app/backups/files'),
        ];

        foreach ($paths as $path) {
            File::ensureDirectoryExists($path, 0750);
        }

        // Touch a marker so operators can confirm production seed ran (no secrets).
        $marker = storage_path('app/private/.production_seeded');
        if (! File::exists($marker)) {
            File::put($marker, json_encode([
                'seeded_at' => now()->toIso8601String(),
                'note' => 'System directories initialized by SystemSettingsSeeder',
            ], JSON_PRETTY_PRINT));
        }
    }
}
