<?php

namespace App\Services;

use App\Models\MatterCategory;
use Illuminate\Support\Str;

class MatterCategoryService
{
    public function ensureDefaults(int $chamberId): void
    {
        if (MatterCategory::forChamber($chamberId)->exists()) {
            return;
        }

        $defaults = [
            'Civil Litigation',
            'Criminal Defence',
            'Corporate Advisory',
            'Family Law',
            'Property & Real Estate',
        ];

        foreach ($defaults as $name) {
            MatterCategory::create([
                'chamber_id' => $chamberId,
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
            ]);
        }
    }
}