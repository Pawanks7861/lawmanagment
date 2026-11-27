<?php

namespace App\Services;

use App\Models\ChamberSetting;

class ChamberDocumentSettings
{
    /**
     * When true, downloads require scan_status=clean unless user may manage quarantine.
     */
    public function requireCleanScan(int $chamberId): bool
    {
        $documents = $this->group($chamberId, 'documents');

        if (! is_array($documents)) {
            return false;
        }

        $value = $documents['require_clean_scan'] ?? false;

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Skip is only allowed when the scanner is disabled and chamber policy does not require a clean scan.
     */
    public function allowSkipWhenScannerDisabled(int $chamberId): bool
    {
        return ! config('malware.scanner_enabled') && ! $this->requireCleanScan($chamberId);
    }

    private function group(int $chamberId, string $group): mixed
    {
        $row = ChamberSetting::query()
            ->where('chamber_id', $chamberId)
            ->where('group', $group)
            ->where('key', 'defaults')
            ->first();

        return $row?->value;
    }
}