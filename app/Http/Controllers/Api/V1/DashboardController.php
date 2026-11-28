<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatterEventResource;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $chamberId = app('current_chamber_id');
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $upcomingHearings = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number'])
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        $todayHearings = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number'])
            ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
            ->orderBy('scheduled_at')
            ->get();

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
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        $recentActivities = $matterEvents
            ->map(fn ($event) => [
                'source' => 'matter_event',
                'id' => $event->id,
                'matter_id' => $event->matter_id,
                'matter_title' => $event->matter?->title,
                'event_type' => $event->event_type,
                'title' => $event->title,
                'description' => $event->description,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
                'creator' => $event->creator?->name,
            ])
            ->merge($activityLogs)
            ->sortByDesc(fn ($row) => $row['occurred_at'] ?? $row['created_at'] ?? '')
            ->take(15)
            ->values();

        $statusOverview = Matter::forChamber($chamberId)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row) => ['status' => $row->status, 'count' => (int) $row->total]);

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

        $feesSummary = [
            'month' => now()->format('Y-m'),
            'currency' => 'INR',
            'entry_count' => $monthlyFeeEntries->count(),
            'fee_entries_total' => $monthlyFeeTotal,
            'invoiced_total' => $monthlyInvoiceTotal,
            'monthly_chart' => $this->monthlyFeesChart($chamberId),
        ];

        return response()->json([
            'data' => [
                'chamber_id' => $chamberId,
                'counts' => [
                    'clients' => Client::forChamber($chamberId)->count(),
                    'matters' => Matter::forChamber($chamberId)->count(),
                    'open_matters' => Matter::forChamber($chamberId)->where('status', 'open')->count(),
                    'upcoming_hearings' => Hearing::forChamber($chamberId)
                        ->where('scheduled_at', '>=', now())
                        ->count(),
                    'pending_tasks' => Task::forChamber($chamberId)->where('status', 'pending')->count(),
                    'documents' => Document::forChamber($chamberId)->count(),
                    'invoices' => Invoice::forChamber($chamberId)->count(),
                    'fee_entries_total' => (string) FeeEntry::forChamber($chamberId)->get(['amount'])
                        ->reduce(fn ($carry, $row) => Money::add($carry ?? Money::zero(), (string) $row->amount), Money::zero()),
                ],
                'upcoming_hearings' => $upcomingHearings->map(fn (Hearing $hearing) => [
                    'id' => $hearing->id,
                    'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                    'hearing_type' => $hearing->hearing_type,
                    'status' => $hearing->status,
                    'matter' => [
                        'id' => $hearing->matter?->id,
                        'title' => $hearing->matter?->title,
                        'matter_number' => $hearing->matter?->matter_number,
                    ],
                ]),
                'today_hearings' => $todayHearings->map(fn (Hearing $hearing) => [
                    'id' => $hearing->id,
                    'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                    'hearing_type' => $hearing->hearing_type,
                    'status' => $hearing->status,
                    'matter' => [
                        'id' => $hearing->matter?->id,
                        'title' => $hearing->matter?->title,
                        'matter_number' => $hearing->matter?->matter_number,
                    ],
                ]),
                'recent_activities' => $recentActivities,
                'case_status_overview' => $statusOverview,
                'fees_summary' => $feesSummary,
                'matter_events_preview' => MatterEventResource::collection($matterEvents),
            ],
        ]);
    }

    /**
     * @return array<int, array{month: string, fee_entries: string, invoiced: string}>
     */
    private function monthlyFeesChart(int $chamberId): array
    {
        $points = [];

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

            $points[] = [
                'month' => $month->format('Y-m'),
                'fee_entries' => $feeTotal,
                'invoiced' => $invoiceTotal,
            ];
        }

        return $points;
    }
}