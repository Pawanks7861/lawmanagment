<?php

namespace App\Services;

use App\Models\CourtSyncProposal;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Payment;
use App\Models\Task;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PracticeAnalyticsService
{
    /**
     * @param  array{date_from?: mixed, date_to?: mixed, advocate_id?: int|null, matter_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function dashboard(int $chamberId, array $filters = []): array
    {
        $advocateId = $filters['advocate_id'] ?? null;
        $matterId = $filters['matter_id'] ?? null;
        $from = isset($filters['date_from']) ? Carbon::parse($filters['date_from'])->startOfDay() : null;
        $to = isset($filters['date_to']) ? Carbon::parse($filters['date_to'])->endOfDay() : null;

        $matters = Matter::forChamber($chamberId)
            ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
            ->when($matterId, fn ($q) => $q->where('id', $matterId));

        $inactiveCutoff = now()->subDays(30);
        $inactiveMatters = (clone $matters)
            ->whereNotIn('status', ['closed', 'archived'])
            ->where(function ($q) use ($inactiveCutoff) {
                $q->whereNull('updated_at')->orWhere('updated_at', '<', $inactiveCutoff);
            })
            ->count();

        $byCategory = (clone $matters)
            ->leftJoin('matter_categories', 'matters.category_id', '=', 'matter_categories.id')
            ->select(DB::raw("COALESCE(matter_categories.name, 'Uncategorized') as category"), DB::raw('count(matters.id) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['category' => $r->category, 'count' => (int) $r->total])
            ->all();

        $byAdvocate = Matter::forChamber($chamberId)
            ->when($matterId, fn ($q) => $q->where('matters.id', $matterId))
            ->leftJoin('users', 'matters.assigned_advocate_id', '=', 'users.id')
            ->select(DB::raw("COALESCE(users.name, 'Unassigned') as advocate"), DB::raw('count(*) as total'))
            ->groupBy('advocate')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['advocate' => $r->advocate, 'count' => (int) $r->total])
            ->all();

        $tz = config('app.timezone', 'Asia/Kolkata');
        $todayStart = now($tz)->startOfDay()->utc();
        $todayEnd = now($tz)->endOfDay()->utc();

        $hearingBase = Hearing::forChamber($chamberId)
            ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
            ->when($matterId, fn ($q) => $q->where('matter_id', $matterId));

        $todaysHearings = (clone $hearingBase)->whereBetween('scheduled_at', [$todayStart, $todayEnd])->where('status', 'scheduled')->count();
        $upcomingHearings = (clone $hearingBase)->where('scheduled_at', '>=', now())->where('status', 'scheduled')->count();
        $prepNeeded = (clone $hearingBase)
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->where(function ($q) {
                $q->whereNull('preparation_status')->orWhere('preparation_status', '!=', 'ready');
            })
            ->count();

        $overdueFollowUps = Task::forChamber($chamberId)
            ->whereNotNull('hearing_id')
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->when($advocateId, fn ($q) => $q->where('assigned_to', $advocateId))
            ->when($matterId, fn ($q) => $q->where('matter_id', $matterId))
            ->count();

        $pendingUpdates = CourtSyncProposal::query()
            ->where('chamber_id', $chamberId)
            ->where('status', 'pending')
            ->count();

        $pendingDeadlines = Task::forChamber($chamberId)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
            ->when($advocateId, fn ($q) => $q->where('assigned_to', $advocateId))
            ->when($matterId, fn ($q) => $q->where('matter_id', $matterId))
            ->count();

        $taskBase = Task::forChamber($chamberId)
            ->when($advocateId, fn ($q) => $q->where('assigned_to', $advocateId))
            ->when($matterId, fn ($q) => $q->where('matter_id', $matterId));

        $overdueTasks = (clone $taskBase)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        $pendingDocReviews = Document::forChamber($chamberId)
            ->whereIn('scan_status', ['pending', 'scanning', 'scan_failed'])
            ->when($matterId, fn ($q) => $q->where('matter_id', $matterId))
            ->count();

        $tasksByAdvocate = Task::forChamber($chamberId)
            ->whereNotIn('tasks.status', ['completed', 'cancelled'])
            ->leftJoin('users', 'tasks.assigned_to', '=', 'users.id')
            ->select(DB::raw("COALESCE(users.name, 'Unassigned') as advocate"), DB::raw('count(*) as total'))
            ->groupBy('advocate')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['advocate' => $r->advocate, 'count' => (int) $r->total])
            ->all();

        $invoiceQuery = Invoice::forChamber($chamberId)->whereNotIn('status', ['void', 'draft']);
        if ($from) {
            $invoiceQuery->whereDate('invoice_date', '>=', $from->toDateString());
        }
        if ($to) {
            $invoiceQuery->whereDate('invoice_date', '<=', $to->toDateString());
        }
        if ($matterId) {
            $invoiceQuery->where('matter_id', $matterId);
        }

        $invoiced = Money::zero();
        $outstanding = Money::zero();
        foreach ((clone $invoiceQuery)->get(['total_amount', 'outstanding_amount']) as $inv) {
            $invoiced = Money::add($invoiced, (string) $inv->total_amount);
            $outstanding = Money::add($outstanding, (string) $inv->outstanding_amount);
        }

        $paymentQuery = Payment::forChamber($chamberId);
        if ($from) {
            $paymentQuery->whereDate('payment_date', '>=', $from->toDateString());
        }
        if ($to) {
            $paymentQuery->whereDate('payment_date', '<=', $to->toDateString());
        }
        $collected = Money::zero();
        foreach ($paymentQuery->get(['amount']) as $p) {
            $collected = Money::add($collected, (string) $p->amount);
        }

        $overdueInvoices = Invoice::forChamber($chamberId)
            ->whereIn('status', ['finalized', 'partially_paid'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->where('outstanding_amount', '>', 0)
            ->count();

        return [
            'filters_applied' => [
                'date_from' => $from?->toDateString(),
                'date_to' => $to?->toDateString(),
                'advocate_id' => $advocateId,
                'matter_id' => $matterId,
            ],
            'matters' => [
                'total' => (int) (clone $matters)->count(),
                'active' => (int) (clone $matters)->whereNotIn('status', ['closed', 'archived'])->count(),
                'closed' => (int) (clone $matters)->where('status', 'closed')->count(),
                'inactive_30d' => (int) $inactiveMatters,
                'by_category' => $byCategory,
                'by_advocate' => $byAdvocate,
            ],
            'court_operations' => [
                'todays_hearings' => $todaysHearings,
                'upcoming_hearings' => $upcomingHearings,
                'hearings_requiring_preparation' => $prepNeeded,
                'overdue_hearing_follow_ups' => $overdueFollowUps,
                'court_updates_pending' => $pendingUpdates,
                'pending_legal_deadlines' => $pendingDeadlines,
            ],
            'team_workload' => [
                'tasks_by_advocate' => $tasksByAdvocate,
                'overdue_tasks' => $overdueTasks,
                'pending_document_reviews' => $pendingDocReviews,
                'open_tasks' => (int) (clone $taskBase)->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'completed_tasks' => (int) (clone $taskBase)->where('status', 'completed')->count(),
            ],
            'financial' => [
                'total_invoiced' => $invoiced,
                'payments_received' => $collected,
                'outstanding_fees' => $outstanding,
                'overdue_invoices' => $overdueInvoices,
                'disclaimer' => 'Operational figures from chamber ledgers — not statutory accounting certification.',
            ],
            'links' => [
                'todays_hearings' => '/hearings/diary?date='.now($tz)->toDateString(),
                'prep' => '/hearings?preparation_status=in_progress',
                'tasks' => '/tasks',
                'overdue_tasks' => '/tasks?status=overdue',
                'invoices' => '/fees/invoices',
                'outstanding' => '/fees/invoices?status=outstanding',
                'court_updates' => '/settings/integrations',
                'inactive_matters' => '/matters?inactive=1',
            ],
        ];
    }
}
