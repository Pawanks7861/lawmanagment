<?php

namespace App\Jobs;

use App\Domain\Hearing\Enums\HearingPreparationStatus;
use App\Models\Hearing;
use App\Models\User;
use App\Notifications\HearingPreparationNotReadyReminder;
use App\Notifications\UpcomingHearingReminder;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendUpcomingHearingReminders implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(public readonly string $window = 'day_before') {}

    public function handle(): void
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $now = Carbon::now($timezone);

        [$start, $end, $cachePrefix] = match ($this->window) {
            'today' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
                'hearing-reminder:today',
            ],
            'preparation' => [
                $now->copy()->addDays(2)->startOfDay(),
                $now->copy()->addDays(3)->endOfDay(),
                'hearing-reminder:prep',
            ],
            default => [
                $now->copy()->addDay()->startOfDay(),
                $now->copy()->addDay()->endOfDay(),
                'hearing-reminder:tomorrow',
            ],
        };

        $hearings = Hearing::withoutGlobalScopes()
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->with(['assignedAdvocate', 'matter:id,title,matter_number'])
            ->get();

        foreach ($hearings as $hearing) {
            $advocate = $hearing->assignedAdvocate;
            if (! $advocate instanceof User) {
                continue;
            }

            if (! $advocate->wantsHearingReminders()) {
                continue;
            }

            $dedupeKey = sprintf(
                '%s:%d:%s:%s',
                $cachePrefix,
                $hearing->id,
                $advocate->id,
                optional($hearing->scheduled_at)->timestamp ?? 'na'
            );

            if (! Cache::add($dedupeKey, 1, now()->addHours(30))) {
                continue;
            }

            app()->instance('current_chamber_id', $hearing->chamber_id);

            try {
                $advocate->notify(new UpcomingHearingReminder($hearing));

                if ($this->window === 'day_before' || $this->window === 'preparation') {
                    $prep = $hearing->preparation_status instanceof HearingPreparationStatus
                        ? $hearing->preparation_status
                        : HearingPreparationStatus::fromNullable(
                            is_string($hearing->preparation_status) ? $hearing->preparation_status : null
                        );
                    if ($prep !== HearingPreparationStatus::Ready) {
                        $prepKey = sprintf(
                            'hearing-reminder:prep-not-ready:%d:%s:%s',
                            $hearing->id,
                            $advocate->id,
                            optional($hearing->scheduled_at)->timestamp ?? 'na'
                        );
                        if (Cache::add($prepKey, 1, now()->addHours(30))) {
                            $advocate->notify(new HearingPreparationNotReadyReminder($hearing));
                        }
                    }
                }
            } catch (\Throwable $e) {
                Cache::forget($dedupeKey);
                Log::warning('Hearing reminder failed', [
                    'hearing_id' => $hearing->id,
                    'user_id' => $advocate->id,
                    'window' => $this->window,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('Hearing reminder job failed permanently', [
            'window' => $this->window,
            'error' => $exception?->getMessage(),
        ]);
    }
}
