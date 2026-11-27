<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CourtCase;
use App\Models\FeeEntry;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\MatterExpense;
use App\Models\Payment;
use App\Models\Task;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function filters(Request $request): array
    {
        return [
            'date_from' => $request->date('date_from') ?: $request->date('from'),
            'date_to' => $request->date('date_to') ?: $request->date('to'),
            'advocate_id' => $request->integer('advocate_id') ?: null,
            'court_id' => $request->integer('court_id') ?: null,
            'matter_type' => $request->filled('matter_type') ? $request->string('matter_type')->toString() : null,
            'status' => $request->filled('status') ? $request->string('status')->toString() : null,
            'client_id' => $request->integer('client_id') ?: null,
        ];
    }

    public function mattersSummary(int $chamberId, array $filters): array
    {
        $query = $this->matterQuery($chamberId, $filters);

        return [
            'total' => (int) $query->count(),
            'by_status' => (clone $query)->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),
            'open' => (int) (clone $query)->where('status', 'open')->count(),
            'closed' => (int) (clone $query)->where('status', 'closed')->count(),
        ];
    }

    public function casesByCategory(int $chamberId, array $filters): array
    {
        $query = $this->matterQuery($chamberId, $filters)
            ->join('matter_categories', 'matters.category_id', '=', 'matter_categories.id')
            ->select('matter_categories.name as category', DB::raw('count(*) as total'))
            ->groupBy('matter_categories.name')
            ->orderByDesc('total');

        return $query->get()->map(fn ($row) => [
            'category' => $row->category,
            'count' => (int) $row->total,
        ])->all();
    }

    public function casesByAdvocate(int $chamberId, array $filters): array
    {
        $query = $this->matterQuery($chamberId, $filters)
            ->join('users', 'matters.assigned_advocate_id', '=', 'users.id')
            ->select('users.name as advocate', DB::raw('count(*) as total'))
            ->groupBy('users.name')
            ->orderByDesc('total');

        return $query->get()->map(fn ($row) => [
            'advocate' => $row->advocate,
            'count' => (int) $row->total,
        ])->all();
    }

    public function upcomingHearings(int $chamberId, array $filters): array
    {
        $query = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'court:id,name'])
            ->where('scheduled_at', '>=', now());

        $this->applyHearingFilters($query, $filters);

        return $query->orderBy('scheduled_at')->limit(100)->get()->map(fn (Hearing $h) => [
            'id' => $h->id,
            'scheduled_at' => $h->scheduled_at?->toIso8601String(),
            'matter' => $h->matter?->only(['id', 'title', 'matter_number']),
            'court' => $h->court?->only(['id', 'name']),
            'status' => $h->status,
        ])->all();
    }

    public function overduePreparations(int $chamberId, array $filters): array
    {
        $query = Hearing::forChamber($chamberId)
            ->with('matter:id,title,matter_number')
            ->where('scheduled_at', '>=', now())
            ->whereIn('preparation_status', ['not_started', 'in_progress']);

        $this->applyHearingFilters($query, $filters);

        return $query->orderBy('scheduled_at')->get()->map(fn (Hearing $h) => [
            'hearing_id' => $h->id,
            'scheduled_at' => $h->scheduled_at?->toIso8601String(),
            'preparation_status' => $h->preparation_status,
            'matter' => $h->matter?->only(['id', 'title', 'matter_number']),
        ])->all();
    }

    public function taskCompletion(int $chamberId, array $filters): array
    {
        $query = Task::forChamber($chamberId);
        $this->applyDateRange($query, $filters, 'created_at');

        $total = (int) (clone $query)->count();
        $completed = (int) (clone $query)->where('status', 'completed')->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
            'by_status' => (clone $query)->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),
        ];
    }

    public function feeCollections(int $chamberId, array $filters): array
    {
        $paymentQuery = Payment::forChamber($chamberId);
        $this->applyDateRange($paymentQuery, $filters, 'payment_date');

        $totalCollected = Money::zero();
        foreach ($paymentQuery->get(['amount']) as $payment) {
            $totalCollected = Money::add($totalCollected, (string) $payment->amount);
        }

        $feeQuery = FeeEntry::forChamber($chamberId);
        $this->applyDateRange($feeQuery, $filters, 'entry_date');
        $feesRecorded = Money::zero();
        foreach ($feeQuery->get(['amount']) as $entry) {
            $feesRecorded = Money::add($feesRecorded, (string) $entry->amount);
        }

        return [
            'fees_recorded' => $feesRecorded,
            'payments_received' => $totalCollected,
            'payment_count' => (int) $paymentQuery->count(),
            'fee_entry_count' => (int) $feeQuery->count(),
        ];
    }

    public function outstandingPayments(int $chamberId, array $filters): array
    {
        $query = Invoice::forChamber($chamberId)
            ->whereIn('status', ['finalized', 'partially_paid'])
            ->when($filters['client_id'], fn ($q) => $q->where('client_id', $filters['client_id']));

        $rows = $query->with('client:id,name')->orderByDesc('outstanding_amount')->get();

        $totalOutstanding = Money::zero();
        foreach ($rows as $invoice) {
            $totalOutstanding = Money::add($totalOutstanding, (string) $invoice->outstanding_amount);
        }

        return [
            'total_outstanding' => $totalOutstanding,
            'invoice_count' => $rows->count(),
            'invoices' => $rows->map(fn (Invoice $inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'client' => $inv->client?->only(['id', 'name']),
                'outstanding_amount' => (string) $inv->outstanding_amount,
                'due_date' => $inv->due_date?->toDateString(),
            ])->all(),
        ];
    }

    public function clientWiseBilling(int $chamberId, array $filters): array
    {
        $query = Invoice::forChamber($chamberId)
            ->whereNotIn('status', ['void', 'draft'])
            ->when($filters['client_id'], fn ($q) => $q->where('client_id', $filters['client_id']));

        $this->applyDateRange($query, $filters, 'invoice_date');

        return $query->select(
            'client_id',
            DB::raw('count(*) as invoice_count'),
            DB::raw('sum(total_amount) as billed_total'),
            DB::raw('sum(amount_paid) as paid_total'),
            DB::raw('sum(outstanding_amount) as outstanding_total')
        )
            ->groupBy('client_id')
            ->with('client:id,name')
            ->get()
            ->map(fn ($row) => [
                'client' => $row->client?->only(['id', 'name']),
                'invoice_count' => (int) $row->invoice_count,
                'billed_total' => number_format((float) $row->billed_total, 2, '.', ''),
                'paid_total' => number_format((float) $row->paid_total, 2, '.', ''),
                'outstanding_total' => number_format((float) $row->outstanding_total, 2, '.', ''),
            ])
            ->all();
    }

    public function matterExpenses(int $chamberId, array $filters): array
    {
        $query = MatterExpense::forChamber($chamberId)->with('matter:id,title,matter_number');
        $this->applyDateRange($query, $filters, 'expense_date');

        if ($filters['client_id']) {
            $query->whereHas('matter', fn ($q) => $q->where('client_id', $filters['client_id']));
        }

        $total = Money::zero();
        $rows = $query->orderByDesc('expense_date')->get();
        foreach ($rows as $expense) {
            $total = Money::add($total, (string) $expense->amount);
        }

        return [
            'total' => $total,
            'count' => $rows->count(),
            'expenses' => $rows->map(fn (MatterExpense $e) => [
                'id' => $e->id,
                'description' => $e->description,
                'amount' => (string) $e->amount,
                'category' => $e->category,
                'billable' => $e->billable,
                'matter' => $e->matter?->only(['id', 'title', 'matter_number']),
            ])->all(),
        ];
    }

    public function chamberWorkload(int $chamberId, array $filters): array
    {
        $advocateId = $filters['advocate_id'];

        return [
            'matters' => (int) Matter::forChamber($chamberId)
                ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
                ->count(),
            'open_tasks' => (int) Task::forChamber($chamberId)
                ->when($advocateId, fn ($q) => $q->where('assigned_to', $advocateId))
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->count(),
            'upcoming_hearings' => (int) Hearing::forChamber($chamberId)
                ->when($advocateId, fn ($q) => $q->where('assigned_advocate_id', $advocateId))
                ->where('scheduled_at', '>=', now())
                ->count(),
            'active_court_cases' => (int) CourtCase::forChamber($chamberId)
                ->where('status', 'active')
                ->count(),
            'clients' => (int) Client::forChamber($chamberId)->count(),
        ];
    }

    public function inactiveMatters(int $chamberId, array $filters, int $days = 30): array
    {
        $cutoff = now()->subDays($days);
        $query = $this->matterQuery($chamberId, $filters)
            ->with(['client:id,name', 'assignedAdvocate:id,name'])
            ->whereNotIn('status', ['closed', 'archived'])
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('updated_at')->orWhere('updated_at', '<', $cutoff);
            })
            ->orderBy('updated_at');

        return $query->limit(200)->get()->map(fn (Matter $m) => [
            'id' => $m->id,
            'matter_number' => $m->matter_number,
            'title' => $m->title,
            'status' => $m->status,
            'client' => $m->client?->only(['id', 'name']),
            'advocate' => $m->assignedAdvocate?->only(['id', 'name']),
            'updated_at' => $m->updated_at?->toIso8601String(),
        ])->all();
    }

    public function pendingTasks(int $chamberId, array $filters): array
    {
        $query = Task::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->when($filters['advocate_id'], fn ($q) => $q->where('assigned_to', $filters['advocate_id']));
        $this->applyDateRange($query, $filters, 'due_date');

        return $query->orderBy('due_date')->limit(200)->get()->map(fn (Task $t) => [
            'id' => $t->id,
            'title' => $t->title,
            'status' => $t->status,
            'due_date' => $t->due_date?->toDateString(),
            'assignee' => $t->assignee?->only(['id', 'name']),
            'matter' => $t->matter?->only(['id', 'title', 'matter_number']),
        ])->all();
    }

    public function overdueTasks(int $chamberId, array $filters): array
    {
        $query = Task::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->when($filters['advocate_id'], fn ($q) => $q->where('assigned_to', $filters['advocate_id']));

        return $query->orderBy('due_date')->limit(200)->get()->map(fn (Task $t) => [
            'id' => $t->id,
            'title' => $t->title,
            'status' => $t->status,
            'due_date' => $t->due_date?->toDateString(),
            'assignee' => $t->assignee?->only(['id', 'name']),
            'matter' => $t->matter?->only(['id', 'title', 'matter_number']),
        ])->all();
    }

    public function adjournmentHistory(int $chamberId, array $filters): array
    {
        $query = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'court:id,name', 'outcomes'])
            ->where(function ($q) {
                $q->where('status', 'adjourned')
                    ->orWhereHas('outcomes', fn ($o) => $o->where('outcome', 'like', '%Adjourn%'));
            });
        $this->applyHearingFilters($query, $filters);
        $this->applyDateRange($query, $filters, 'scheduled_at');

        return $query->orderByDesc('scheduled_at')->limit(200)->get()->map(function (Hearing $h) {
            $outcome = $h->outcomes->sortByDesc('id')->first();

            return [
                'hearing_id' => $h->id,
                'scheduled_at' => $h->scheduled_at?->toIso8601String(),
                'matter' => $h->matter?->only(['id', 'title', 'matter_number']),
                'court' => $h->court?->only(['id', 'name']),
                'outcome' => $outcome?->outcome,
                'next_hearing_date' => $outcome?->next_hearing_date,
            ];
        })->all();
    }

    public function invoiceRegister(int $chamberId, array $filters): array
    {
        $query = Invoice::forChamber($chamberId)
            ->with(['client:id,name', 'matter:id,title,matter_number'])
            ->when($filters['client_id'], fn ($q) => $q->where('client_id', $filters['client_id']))
            ->when($filters['status'], fn ($q) => $q->where('status', $filters['status']));
        $this->applyDateRange($query, $filters, 'invoice_date');

        return $query->orderByDesc('invoice_date')->limit(300)->get()->map(fn (Invoice $inv) => [
            'id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'invoice_date' => $inv->invoice_date?->toDateString(),
            'due_date' => $inv->due_date?->toDateString(),
            'status' => $inv->status instanceof \BackedEnum ? $inv->status->value : $inv->status,
            'total_amount' => (string) $inv->total_amount,
            'amount_paid' => (string) $inv->amount_paid,
            'outstanding_amount' => (string) $inv->outstanding_amount,
            'client' => $inv->client?->only(['id', 'name']),
            'matter' => $inv->matter?->only(['id', 'title', 'matter_number']),
        ])->all();
    }

    public function monthlyIncomeSummary(int $chamberId, array $filters): array
    {
        $paymentQuery = Payment::forChamber($chamberId);
        $this->applyDateRange($paymentQuery, $filters, 'payment_date');

        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', payment_date)"
            : "DATE_FORMAT(payment_date, '%Y-%m')";

        $rows = $paymentQuery
            ->select(DB::raw("{$monthExpr} as month"), DB::raw('sum(amount) as total'), DB::raw('count(*) as payment_count'))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'disclaimer' => 'Operational collection summary — not statutory accounting certification.',
            'months' => $rows->map(fn ($r) => [
                'month' => $r->month,
                'total' => number_format((float) $r->total, 2, '.', ''),
                'payment_count' => (int) $r->payment_count,
            ])->all(),
        ];
    }

    public function teamProductivity(int $chamberId, ?int $viewerId, bool $canViewAll): array
    {
        $users = DB::table('chamber_members')
            ->join('users', 'chamber_members.user_id', '=', 'users.id')
            ->where('chamber_members.chamber_id', $chamberId)
            ->where('chamber_members.status', 'active')
            ->when(! $canViewAll && $viewerId, fn ($q) => $q->where('users.id', $viewerId))
            ->select('users.id', 'users.name')
            ->orderBy('users.name')
            ->get();

        return $users->map(function ($user) use ($chamberId) {
            return [
                'advocate_id' => $user->id,
                'name' => $user->name,
                'assigned_matters' => (int) Matter::forChamber($chamberId)
                    ->where('assigned_advocate_id', $user->id)
                    ->whereNotIn('status', ['closed', 'archived'])
                    ->count(),
                'upcoming_hearings' => (int) Hearing::forChamber($chamberId)
                    ->where('assigned_advocate_id', $user->id)
                    ->where('status', 'scheduled')
                    ->where('scheduled_at', '>=', now())
                    ->count(),
                'open_tasks' => (int) Task::forChamber($chamberId)
                    ->where('assigned_to', $user->id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->count(),
                'overdue_tasks' => (int) Task::forChamber($chamberId)
                    ->where('assigned_to', $user->id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now()->toDateString())
                    ->count(),
                'prep_pending' => (int) Hearing::forChamber($chamberId)
                    ->where('assigned_advocate_id', $user->id)
                    ->where('status', 'scheduled')
                    ->where('scheduled_at', '>=', now())
                    ->where(function ($q) {
                        $q->whereNull('preparation_status')->orWhere('preparation_status', '!=', 'ready');
                    })
                    ->count(),
                'completed_tasks_30d' => (int) Task::forChamber($chamberId)
                    ->where('assigned_to', $user->id)
                    ->where('status', 'completed')
                    ->where('updated_at', '>=', now()->subDays(30))
                    ->count(),
            ];
        })->all();
    }

    private function matterQuery(int $chamberId, array $filters): Builder
    {
        $query = Matter::forChamber($chamberId);
        if ($filters['advocate_id']) {
            $query->where('assigned_advocate_id', $filters['advocate_id']);
        }
        if ($filters['client_id']) {
            $query->where('client_id', $filters['client_id']);
        }
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }
        if ($filters['matter_type']) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['matter_type']));
        }
        $this->applyDateRange($query, $filters, 'opened_date');

        return $query;
    }

    private function applyHearingFilters(Builder $query, array $filters): void
    {
        if ($filters['advocate_id']) {
            $query->where('assigned_advocate_id', $filters['advocate_id']);
        }
        if ($filters['court_id']) {
            $query->where('court_id', $filters['court_id']);
        }
        if ($filters['client_id']) {
            $query->whereHas('matter', fn ($q) => $q->where('client_id', $filters['client_id']));
        }
    }

    private function applyDateRange(Builder $query, array $filters, string $column): void
    {
        if ($filters['date_from']) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }
}