<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Operational diagnostics only — no matter titles, documents, AI prompts, or ledgers.
 */
class OpsHealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->hasRole(['chamber_owner', 'platform_super_admin'])
            || $request->user()?->can('settings.manage'),
            403
        );

        $failedJobs = 0;
        if (Schema::hasTable('failed_jobs')) {
            $failedJobs = (int) DB::table('failed_jobs')->count();
        }

        $pendingJobs = 0;
        if (Schema::hasTable('jobs')) {
            $pendingJobs = (int) DB::table('jobs')->count();
        }

        $dbOk = true;
        try {
            DB::select('select 1 as ok');
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'data' => [
                'app_env' => app()->environment(),
                'app_debug' => (bool) config('app.debug'),
                'timezone' => config('app.timezone'),
                'database_ok' => $dbOk,
                'queue_connection' => config('queue.default'),
                'pending_jobs' => $pendingJobs,
                'failed_jobs' => $failedJobs,
                'mailer' => config('mail.default'),
                'court_mock_enabled' => (bool) config('court_providers.mock_enabled'),
                'malware_scanner_enabled' => (bool) config('malware.scanner_enabled'),
                'note' => 'Operational metrics only. Confidential chamber records are not exposed here.',
            ],
        ]);
    }
}
