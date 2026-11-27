<?php

namespace App\Services;

use App\Models\ChamberSetting;

class ChamberSecuritySettings
{
    public function requireTwoFactor(int $chamberId): bool
    {
        $row = ChamberSetting::query()
            ->where('chamber_id', $chamberId)
            ->where('group', 'security')
            ->where('key', 'require_two_factor')
            ->first();

        if ($row === null) {
            return false;
        }

        $value = $row->value;

        if (is_bool($value)) {
            return $value;
        }

        if (is_array($value) && array_key_exists('enabled', $value)) {
            return (bool) $value['enabled'];
        }

        return (bool) $value;
    }

    public function setRequireTwoFactor(int $chamberId, bool $required): void
    {
        ChamberSetting::query()->updateOrCreate(
            [
                'chamber_id' => $chamberId,
                'group' => 'security',
                'key' => 'require_two_factor',
            ],
            ['value' => $required]
        );
    }
}