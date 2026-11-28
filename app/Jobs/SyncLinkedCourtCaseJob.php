<?php

namespace App\Jobs;

use App\Models\CourtCaseExternalLink;
use App\Services\CourtCaseSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncLinkedCourtCaseJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $linkId,
        public readonly int $userId = 0,
        public readonly string $trigger = 'scheduled',
    ) {}

    public function handle(CourtCaseSyncService $sync): void
    {
        $link = CourtCaseExternalLink::query()->with(['courtCase', 'connection'])->find($this->linkId);
        if (! $link || ! $link->courtCase || ! $link->connection) {
            return;
        }

        if (! $link->connection->auto_sync_enabled) {
            return;
        }

        app()->instance('current_chamber_id', $link->chamber_id);

        try {
            $sync->sync($link->courtCase, $link, $this->userId ?: (int) ($link->linked_by ?? 0), $this->trigger);
        } catch (\Throwable $e) {
            Log::warning('Scheduled court sync failed', [
                'link_id' => $this->linkId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
