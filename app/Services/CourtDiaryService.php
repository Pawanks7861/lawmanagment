<?php

namespace App\Services;

use App\Models\Hearing;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CourtDiaryService
{
    /**
     * @param  array{date?: string, court_id?: int|null, advocate_id?: int|null, per_page?: int}  $filters
     */
    public function daily(int $chamberId, array $filters = []): LengthAwarePaginator
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $date = Carbon::parse($filters['date'] ?? now($tz)->toDateString(), $tz);

        return Hearing::forChamber($chamberId)
            ->with([
                'matter:id,title,matter_number',
                'court:id,name',
                'courtCase:id,case_number,title',
                'assignedAdvocate:id,name',
                'outcomes',
            ])
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay()->utc(), $date->copy()->endOfDay()->utc()])
            ->when(! empty($filters['court_id']), fn ($q) => $q->where('court_id', $filters['court_id']))
            ->when(! empty($filters['advocate_id']), fn ($q) => $q->where('assigned_advocate_id', $filters['advocate_id']))
            ->orderBy('scheduled_at')
            ->orderBy('item_number')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->through(function (Hearing $h) {
                $outcome = $h->outcomes->sortByDesc('id')->first();

                return [
                    'id' => $h->id,
                    'hearing_date' => $h->scheduled_at?->timezone(config('app.timezone'))->toDateString(),
                    'hearing_time' => $h->hearing_time ?: null,
                    'court' => $h->court?->name,
                    'courtroom' => $h->courtroom,
                    'case_number' => $h->courtCase?->case_number,
                    'case_title' => $h->courtCase?->title ?: $h->matter?->title ?: $h->title,
                    'item_number' => $h->item_number,
                    'purpose' => $h->purpose ?: $h->title,
                    'assigned_advocate' => $h->assignedAdvocate?->name,
                    'preparation_status' => $h->preparation_status instanceof \BackedEnum
                        ? $h->preparation_status->value
                        : $h->preparation_status,
                    'status' => $h->status instanceof \BackedEnum ? $h->status->value : $h->status,
                    'outcome' => $outcome?->outcome,
                    'next_action' => $outcome?->next_hearing_date
                        ? 'Next hearing '.optional($outcome->next_hearing_date)->toDateString()
                        : ((($h->status instanceof \BackedEnum ? $h->status->value : (string) $h->status) === 'scheduled')
                            ? 'Attend / prepare'
                            : null),
                    'matter_id' => $h->matter_id,
                    'links' => [
                        'hearing' => '/hearings/'.$h->id,
                        'prepare' => '/hearings/'.$h->id.'?tab=preparation',
                        'outcome' => '/hearings/'.$h->id.'?tab=outcome',
                    ],
                ];
            });
    }
}
