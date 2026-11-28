<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Prefer ChamberOwnerSeeder (works local + production via .env).
 */
class LocalChamberOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ChamberOwnerSeeder::class);
    }
}
