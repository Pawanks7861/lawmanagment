<?php

namespace App\Services;

use App\Models\CourtSyncProposal;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\LegalDeadline;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;

class MyLegalDayService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(User $user, array $filters = []): array
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $range = $filters['range'] ?? 'today';
        $day = ! empty($filters['date'])
            ? Carbon::parse($filters['date'], $tz)->startOfDay()
            : Carbon::now($tz)->startOfDay();

        [$from, $to] = match ($range) {
            'tomorrow' => [$day->copy()->addDay(), $day->copy()->addDay()->endOfDay()],
            'week' => [$day->copy()->startOfWeek(), $day->copy()->endOfWeek()->endOfDay()],
            'custom' => [
                Carbon::parse($filters['from'] ?? $day->toDateString(), $tz)->startOfDay(),
                Carbon::parse($filters['to'] ?? $day->toDateString(), $tz)->endOfDay(),
            ],
            default => [$day->copy(), $day->copy()->endOfDay()],
        };

        $advocateId = ! empty($filters['advocate_id'])
            ? (int) $filters['advocate_id']
            : (empty($filters['team_view']) ? (int) $user->id : null);

        $hearingsQuery = Hearing::query()
            ->with(['matter:id,title,matter_number,client_id', 'matter.client:id,name', 'court:id,name', 'courtCase:id,case_number,title,cnr_number', 'assignedAdvocate:id,name'])
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
            ->when(! empty($filters['court_id']), fn ($q) => $q->where('court_id', (int) $filters['court_id']))
            ->when(! empty($filters['matter_id']), fn ($q) => $q->where('matter_id', (int) $filters['matter_id']))
            ->when(! empty($filters['preparation_status']), fn ($q) => $q->where('preparation_status', $filters['preparation_status']))
            ->orderBy('scheduled_at');

        $hearings = $hearingsQuery->get();

        $tomorrowFrom = Carbon::now($tz)->addDay()->startOfDay();
        $tomorrowTo = $tomorrowFrom->copy()->endOfDay();
        $tomorrowPrep = Hearing::query()
            ->with(['court:id,name', 'courtCase:id,case_number,title', 'assignedAdvocate:id,name'])
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$tomorrowFrom->copy()->utc(), $tomorrowTo->copy()->utc()])
            ->where(function ($q) {
                $q->whereNull('preparation_status')
                    ->orWhere('preparation_status', '!=', 'ready');
            })
            ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
            ->orderBy('scheduled_at')
            ->limit(30)
            ->get();

        $tasks = Task::query()
            ->with(['matter:id,title,matter_number'])
            ->where('assigned_to', $advocateId ?: $user->id)
            ->where('status', '!=', 'completed')
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->limit(40)
            ->get();

        $deadlines = LegalDeadline::query()
            ->whereDate('due_date', '<=', Carbon::now($tz)->addDays(7)->toDateString())
            ->where('status', '!=', 'completed')
            ->orderBy('due_date')
            ->limit(20)
            ->get();

        $docsPending = Document::query()
            ->whereIn('scan_status', ['pending', 'scanning', 'quarantined'])
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'title', 'scan_status', 'matter_id', 'created_at']);

        $courtUpdates = CourtSyncProposal::query()
            ->where('status', 'pending')
            ->with('courtCase:id,case_number,title,matter_id')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $needingPrep = $hearings->filter(function ($h) {
            $prep = $h->preparation_status;
            $value = $prep instanceof \BackedEnum ? $prep->value : (string) $prep;

            return $value !== 'ready';
        });

        return [
            'greeting' => [
                'name' => $user->name,
                'date' => Carbon::now($tz)->toDateString(),
                'timezone' => $tz,
                'message' => 'Your court schedule and pending legal work for today.',
            ],
            'cards' => [
                'todays_hearings' => $range === 'today' ? $hearings->count() : Hearing::query()
                    ->where('status', 'scheduled')
                    ->whereBetween('scheduled_at', [Carbon::now($tz)->startOfDay()->utc(), Carbon::now($tz)->endOfDay()->utc()])
                    ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
                    ->count(),
                'hearings_requiring_preparation' => $needingPrep->count() + $tomorrowPrep->count(),
                'pending_filing_deadlines' => $deadlines->count(),
                'my_pending_tasks' => $tasks->count(),
                'documents_pending_review' => $docsPending->count(),
            ],
            'todays_schedule' => $hearings,
            'tomorrow_preparation' => $tomorrowPrep,
            'pending_tasks' => $tasks,
            'pending_deadlines' => $deadlines,
            'documents_pending_review' => $docsPending,
            'court_updates' => $courtUpdates,
            'filters_applied' => [
                'range' => $range,
                'advocate_id' => $advocateId,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'meta' => [
                'court_updates_note' => 'Provider updates are not official confirmation until reviewed.',
            ],
        ];
    }
}
