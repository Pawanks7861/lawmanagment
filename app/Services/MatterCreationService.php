<?php

namespace App\Services;

use App\Models\Matter;

class MatterCreationService
{
    public function __construct(private readonly MatterService $matterService)
    {
    }

    public function create(array $attributes, ?int $userId = null): Matter
    {
        $chamberId = $attributes['chamber_id'] ?? app('current_chamber_id');

        return $this->matterService->create($chamberId, $attributes, $userId ?? auth()->id());
    }
}