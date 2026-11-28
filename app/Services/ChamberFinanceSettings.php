<?php

namespace App\Services;

use App\Models\ChamberSetting;

/**
 * Tax and currency settings are read from chamber_settings (group finance).
 * Do not assume GST applies to every chamber.
 */
class ChamberFinanceSettings
{
    public function currency(int $chamberId): string
    {
        $setting = $this->get($chamberId, 'currency');

        return is_string($setting) ? $setting : 'INR';
    }

    /**
     * @return array{enabled: bool, rate: string, label: string}
     */
    public function tax(int $chamberId): array
    {
        $tax = $this->get($chamberId, 'tax');

        if (! is_array($tax)) {
            return ['enabled' => false, 'rate' => '0.00', 'label' => 'Tax'];
        }

        return [
            'enabled' => (bool) ($tax['enabled'] ?? false),
            'rate' => number_format((float) ($tax['rate'] ?? 0), 2, '.', ''),
            'label' => (string) ($tax['label'] ?? 'Tax'),
        ];
    }

    private function get(int $chamberId, string $key): mixed
    {
        $row = ChamberSetting::query()
            ->where('chamber_id', $chamberId)
            ->where('group', 'finance')
            ->where('key', $key)
            ->first();

        return $row?->value;
    }
}