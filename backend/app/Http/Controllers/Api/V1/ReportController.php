<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function mattersSummary(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('matters_summary', $this->reportService->mattersSummary(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function casesByCategory(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('cases_by_category', $this->reportService->casesByCategory(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function casesByAdvocate(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('cases_by_advocate', $this->reportService->casesByAdvocate(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function upcomingHearings(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('upcoming_hearings', $this->reportService->upcomingHearings(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function overduePreparations(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('overdue_preparations', $this->reportService->overduePreparations(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function taskCompletion(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('task_completion', $this->reportService->taskCompletion(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function feeCollections(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('fee_collections', $this->reportService->feeCollections(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function outstandingPayments(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('outstanding_payments', $this->reportService->outstandingPayments(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function clientWiseBilling(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('client_wise_billing', $this->reportService->clientWiseBilling(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function matterExpenses(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('matter_expenses', $this->reportService->matterExpenses(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function chamberWorkload(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('chamber_workload', $this->reportService->chamberWorkload(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function inactiveMatters(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('inactive_matters', $this->reportService->inactiveMatters(
            app('current_chamber_id'),
            $this->reportService->filters($request),
            max(7, min(180, $request->integer('days') ?: 30))
        ));
    }

    public function pendingTasks(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('pending_tasks', $this->reportService->pendingTasks(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function overdueTasks(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('overdue_tasks', $this->reportService->overdueTasks(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function adjournmentHistory(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('adjournment_history', $this->reportService->adjournmentHistory(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function invoiceRegister(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('invoice_register', $this->reportService->invoiceRegister(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function monthlyIncomeSummary(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return $this->report('monthly_income_summary', $this->reportService->monthlyIncomeSummary(
            app('current_chamber_id'),
            $this->reportService->filters($request)
        ));
    }

    public function exportInvoiceRegisterCsv(Request $request): StreamedResponse
    {
        $this->authorizeReports($request);
        $payload = $this->reportService->invoiceRegister(app('current_chamber_id'), $this->reportService->filters($request));
        $rows = [['invoice_number', 'date', 'client', 'status', 'total', 'paid', 'outstanding']];
        foreach ($payload as $row) {
            $rows[] = [
                $row['invoice_number'],
                $row['invoice_date'] ?? '',
                $row['client']['name'] ?? '',
                $row['status'],
                $row['total_amount'],
                $row['amount_paid'],
                $row['outstanding_amount'],
            ];
        }

        return $this->csvResponse('invoice-register.csv', $rows);
    }

    public function exportFeeCollectionsCsv(Request $request): StreamedResponse
    {
        $this->authorizeReports($request);
        $payload = $this->reportService->feeCollections(app('current_chamber_id'), $this->reportService->filters($request));

        return $this->csvResponse('fee-collections.csv', [
            ['fees_recorded', 'payments_received', 'payment_count', 'fee_entry_count'],
            [$payload['fees_recorded'], $payload['payments_received'], $payload['payment_count'], $payload['fee_entry_count']],
        ]);
    }

    public function exportOutstandingPaymentsCsv(Request $request): StreamedResponse
    {
        $this->authorizeReports($request);
        $payload = $this->reportService->outstandingPayments(app('current_chamber_id'), $this->reportService->filters($request));

        $rows = [['invoice_number', 'client', 'outstanding_amount', 'due_date']];
        foreach ($payload['invoices'] as $row) {
            $rows[] = [
                $row['invoice_number'],
                $row['client']['name'] ?? '',
                $row['outstanding_amount'],
                $row['due_date'] ?? '',
            ];
        }

        return $this->csvResponse('outstanding-payments.csv', $rows);
    }

    public function exportClientWiseBillingCsv(Request $request): StreamedResponse
    {
        $this->authorizeReports($request);
        $payload = $this->reportService->clientWiseBilling(app('current_chamber_id'), $this->reportService->filters($request));

        $rows = [['client', 'invoice_count', 'billed_total', 'paid_total', 'outstanding_total']];
        foreach ($payload as $row) {
            $rows[] = [
                $row['client']['name'] ?? '',
                $row['invoice_count'],
                $row['billed_total'],
                $row['paid_total'],
                $row['outstanding_total'],
            ];
        }

        return $this->csvResponse('client-wise-billing.csv', $rows);
    }

    private function authorizeReports(Request $request): void
    {
        $user = $request->user();
        if (! $user->can('reports.view') && ! $user->can('invoices.view')) {
            abort(403);
        }
    }

    private function report(string $key, array $data): JsonResponse
    {
        return response()->json([
            'data' => [
                'report' => $key,
                'generated_at' => now()->toIso8601String(),
                'filters' => $this->reportService->filters(request()),
                'result' => $data,
            ],
        ]);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function csvResponse(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}