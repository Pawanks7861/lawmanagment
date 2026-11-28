<?php

namespace App\Jobs;

use App\Models\IntegrationConnection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatches sync jobs only for connections with auto_sync_enabled.
 * Never enables itself for unconfigured external providers.
 */
class DispatchScheduledCourtSyncs implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        $connections = IntegrationConnection::query()
            ->where('auto_sync_enabled', true)
            ->where('status', 'connected')
            ->whereNotIn('provider', ['manual', 'file_import'])
            ->get();

        foreach ($connections as $connection) {
            $interval = max(15, (int) ($connection->sync_interval_minutes ?: 1440));
            if ($connection->last_synced_at && $connection->last_synced_at->gt(now()->subMinutes($interval))) {
                continue;
            }

            foreach ($connection->externalLinks()->cursor() as $link) {
                SyncLinkedCourtCaseJob::dispatch($link->id, 0, 'scheduled');
            }
        }
    }
}
