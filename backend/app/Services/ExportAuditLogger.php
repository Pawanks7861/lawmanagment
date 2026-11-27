<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class ExportAuditLogger
{
    public function logPdfExport(User $user, string $exportType, ?int $subjectId, Request $request): void
    {
        $chamberId = app()->bound('current_chamber_id') ? (int) app('current_chamber_id') : (int) $user->current_chamber_id;
        $ip = $request->ip();

        AuditLog::create([
            'chamber_id' => $chamberId,
            'user_id' => $user->id,
            'event' => 'pdf_export',
            'auditable_type' => 'pdf_export',
            'auditable_id' => $subjectId ?? 0,
            'new_values' => [
                'export_type' => $exportType,
                'subject_id' => $subjectId,
            ],
            'ip_address' => $ip,
        ]);

        ActivityLog::create([
            'chamber_id' => $chamberId,
            'log_name' => 'pdf_export',
            'description' => "Exported PDF: {$exportType}".($subjectId ? " (#{$subjectId})" : ''),
            'causer_type' => User::class,
            'causer_id' => $user->id,
            'properties' => [
                'export_type' => $exportType,
                'subject_id' => $subjectId,
                'ip' => $ip,
            ],
        ]);
    }
}