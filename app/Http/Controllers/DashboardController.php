<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Document;
use App\Models\FeeEntry;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\MatterEvent;
use App\Models\Task;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $weekEnd = now()->copy()->addDays(7)->endOfDay();

        $upcomingHearings = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number'])
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get()
            ->map(fn (Hearing $hearing) => [
                'id' => $hearing->id,
                'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                'hearing_type' => $hearing->hearing_type,
                'status' => $hearing->status instanceof \BackedEnum ? $hearing->status->value : $hearing->status,
                'matter' => $hearing->matter?->only(['id', 'title', 'matter_number']),
            ]);

        $calendarMarks = Hearing::forChamber($chamberId)
            ->whereBetween('scheduled_at', [now()->startOfMonth(), now()->endOfMonth()->addMonth()])
            ->get(['scheduled_at'])
            ->groupBy(fn (Hearing $h) => $h->scheduled_at?->toDateString())
            ->map(fn ($group, $date) => ['date' => $date, 'count' => $group->count()])
            ->values();

        $matterEvents = MatterEvent::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'creator:id,name'])
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        $activityLogs = ActivityLog::forChamber($chamberId)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $log) => [
                'source' => 'activity_log',
                'id' => $log->id,
                'title' => $log->description,
                'description' => $log->description,
                'occurred_at' => $log->created_at?->toIso8601String(),
            ]);

        $recentActivities = $matterEvents
            ->map(fn ($event) => [
                'source' => 'matter_event',
                'id' => $event->id,
                'title' => $event->title ?: $event->event_type,
                'description' => $event->description,
                'matter_title' => $event->matter?->title,
                'creator' => $event->creator?->name,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
            ])
            ->merge($activityLogs)
            ->sortByDesc(fn ($row) => $row['occurred_at'] ?? '')
            ->take(12)
            ->values();

        $statusOverview = Matter::forChamber($chamberId)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status instanceof \BackedEnum ? $row->status->value : $row->status,
                'count' => (int) $row->total,
            ]);

        $monthlyFeeEntries = FeeEntry::forChamber($chamberId)
            ->whereBetween('entry_date', [$monthStart, $monthEnd])
            ->get(['amount']);

        $monthlyFeeTotal = Money::zero();
        foreach ($monthlyFeeEntries as $entry) {
            $monthlyFeeTotal = Money::add($monthlyFeeTotal, (string) $entry->amount);
        }

        $monthlyInvoiced = Invoice::forChamber($chamberId)
            ->whereNotIn('status', ['void', 'draft'])
            ->whereBetween('invoice_date', [$monthStart, $monthEnd])
            ->get(['total_amount']);

        $monthlyInvoiceTotal = Money::zero();
        foreach ($monthlyInvoiced as $invoice) {
            $monthlyInvoiceTotal = Money::add($monthlyInvoiceTotal, (string) $invoice->total_amount);
        }

        $ytdFees = Money::zero();
        foreach (
            FeeEntry::forChamber($chamberId)
                ->whereYear('entry_date', now()->year)
                ->get(['amount']) as $entry
        ) {
            $ytdFees = Money::add($ytdFees, (string) $entry->amount);
        }

        $feesChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $feeTotal = Money::zero();
            foreach (
                FeeEntry::forChamber($chamberId)
                    ->whereBetween('entry_date', [$start, $end])
                    ->get(['amount']) as $entry
            ) {
                $feeTotal = Money::add($feeTotal, (string) $entry->amount);
            }

            $invoiceTotal = Money::zero();
            foreach (
                Invoice::forChamber($chamberId)
                    ->whereNotIn('status', ['void', 'draft'])
                    ->whereBetween('invoice_date', [$start, $end])
                    ->get(['total_amount']) as $invoice
            ) {
                $invoiceTotal = Money::add($invoiceTotal, (string) $invoice->total_amount);
            }

            $feesChart[] = [
                'month' => $month->format('M'),
                'fee_entries' => (float) $feeTotal,
                'invoiced' => (float) $invoiceTotal,
            ];
        }

        $firstName = collect(explode(' ', (string) $request->user()?->name))->first() ?: 'Chamber';

        return Inertia::render('Dashboard', [
            'userName' => $request->user()?->name,
            'greetingName' => $firstName,
            'counts' => [
                'clients' => Client::forChamber($chamberId)->count(),
                'matters' => Matter::forChamber($chamberId)->count(),
                'open_matters' => Matter::forChamber($chamberId)->where('status', 'open')->count(),
                'upcoming_hearings' => Hearing::forChamber($chamberId)
                    ->whereBetween('scheduled_at', [now(), $weekEnd])
                    ->count(),
                'pending_tasks' => Task::forChamber($chamberId)->where('status', 'pending')->count(),
                'documents' => Document::forChamber($chamberId)->count(),
                'invoices' => Invoice::forChamber($chamberId)->count(),
                'fees_ytd' => (float) $ytdFees,
                'today_hearings' => Hearing::forChamber($chamberId)
                    ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
                    ->count(),
            ],
            'upcomingHearings' => $upcomingHearings,
            'recentActivities' => $recentActivities,
            'caseStatusOverview' => $statusOverview,
            'calendarMarks' => $calendarMarks,
            'feesSummary' => [
                'month' => now()->format('Y-m'),
                'currency' => 'INR',
                'entry_count' => $monthlyFeeEntries->count(),
                'fee_entries_total' => (float) $monthlyFeeTotal,
                'invoiced_total' => (float) $monthlyInvoiceTotal,
                'monthly_chart' => $feesChart,
            ],
        ]);
    }
}
