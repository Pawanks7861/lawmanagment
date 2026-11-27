<?php

namespace App\Services;

use App\Models\CauseList;
use App\Models\Chamber;
use App\Models\Client;
use App\Models\CourtCase;
use App\Models\GeneratedDocument;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\MatterEvent;
use App\Models\Payment;
use App\Models\Task;
use App\Models\User;
use App\Support\MatterAccess;
use App\Support\PdfFormatting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfExportService
{
    public function __construct(private readonly ExportAuditLogger $auditLogger) {}

    public function caseSummary(Request $request): StreamedResponse
    {
        $data = $request->validate(['court_case_id' => ['required', 'integer']]);
        $courtCase = CourtCase::query()->with(['matter.client', 'matter.category', 'court'])->findOrFail($data['court_case_id']);
        $matter = $courtCase->matter;
        abort_unless($matter && Gate::forUser($request->user())->allows('view', $matter), 403);
        abort_unless(MatterAccess::canViewMatter($request->user(), $matter), 403);

        return $this->stream(
            $request,
            'case-summary',
            $courtCase->id,
            'case-summary-'.$courtCase->id.'.pdf',
            'pdf.case-summary',
            $this->baseViewData($request, 'Case summary', [
                'courtCase' => $courtCase,
                'matter' => $matter,
            ])
        );
    }

    public function hearingSchedule(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->can('reports.view') && $user->can('hearings.view'), 403);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'advocate_id' => ['nullable', 'integer'],
        ]);

        $chamberId = (int) app('current_chamber_id');
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : now()->startOfDay();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->addDays(30)->endOfDay();

        $query = Hearing::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'court:id,name', 'assignedAdvocate:id,name'])
            ->whereBetween('scheduled_at', [$from, $to])
            ->when($data['advocate_id'] ?? null, fn ($q, $id) => $q->where('assigned_advocate_id', $id))
            ->orderBy('scheduled_at');

        $hearings = $query->get();

        return $this->stream(
            $request,
            'hearing-schedule',
            null,
            'hearing-schedule.pdf',
            'pdf.hearing-schedule',
            $this->baseViewData($request, 'Hearing schedule', [
                'hearings' => $hearings,
                'from' => $from,
                'to' => $to,
            ])
        );
    }

    public function dailyCauseList(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->can('hearings.view') || $user->can('reports.view'), 403);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'court_id' => ['nullable', 'integer'],
        ]);

        $chamberId = (int) app('current_chamber_id');
        $date = Carbon::parse($data['date'])->toDateString();

        $lists = CauseList::forChamber($chamberId)
            ->with(['entries.courtCase', 'court', 'advocate:id,name'])
            ->whereDate('list_date', $date)
            ->when($data['court_id'] ?? null, fn ($q, $id) => $q->where('court_id', $id))
            ->orderBy('court_id')
            ->get();

        $entries = [];
        foreach ($lists as $list) {
            foreach ($list->entries as $entry) {
                $entries[] = [
                    'court' => $list->court?->name,
                    'serial' => $entry->serial_number,
                    'item' => $entry->item_number,
                    'case_number' => $entry->case_number ?: $entry->courtCase?->case_number,
                    'remarks' => $entry->remarks,
                ];
            }
        }

        return $this->stream(
            $request,
            'daily-cause-list',
            null,
            'daily-cause-list-'.$date.'.pdf',
            'pdf.daily-cause-list',
            $this->baseViewData($request, 'Daily cause list', [
                'listDate' => $date,
                'entries' => $entries,
            ])
        );
    }

    public function courtDiary(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->can('hearings.view'), 403);

        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'court_id' => ['nullable', 'integer'],
            'advocate_id' => ['nullable', 'integer'],
        ]);

        $tz = config('app.timezone', 'Asia/Kolkata');
        $date = Carbon::parse($data['date'] ?? now($tz)->toDateString(), $tz);
        $chamberId = (int) app('current_chamber_id');

        $hearings = Hearing::forChamber($chamberId)
            ->with([
                'matter:id,title,matter_number',
                'court:id,name',
                'courtCase:id,case_number,title',
                'assignedAdvocate:id,name',
                'outcomes',
            ])
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay()->utc(), $date->copy()->endOfDay()->utc()])
            ->when($data['court_id'] ?? null, fn ($q, $id) => $q->where('court_id', $id))
            ->when($data['advocate_id'] ?? null, fn ($q, $id) => $q->where('assigned_advocate_id', $id))
            ->orderBy('scheduled_at')
            ->orderBy('item_number')
            ->get();

        return $this->stream(
            $request,
            'court-diary',
            null,
            'court-diary-'.$date->toDateString().'.pdf',
            'pdf.court-diary',
            $this->baseViewData($request, 'Daily court diary', [
                'diaryDate' => $date->toDateString(),
                'hearings' => $hearings,
            ])
        );
    }

    public function clientStatement(Request $request): StreamedResponse
    {
        $data = $request->validate(['client_id' => ['required', 'integer']]);
        $client = Client::query()->findOrFail($data['client_id']);
        abort_unless(Gate::forUser($request->user())->allows('view', $client), 403);

        $chamberId = (int) app('current_chamber_id');
        $invoices = Invoice::forChamber($chamberId)->where('client_id', $client->id)->orderByDesc('invoice_date')->get();
        $payments = Payment::forChamber($chamberId)->where('client_id', $client->id)->orderByDesc('payment_date')->get();

        return $this->stream(
            $request,
            'client-statement',
            $client->id,
            'client-statement-'.$client->client_number.'.pdf',
            'pdf.client-statement',
            $this->baseViewData($request, 'Client statement', [
                'client' => $client,
                'invoices' => $invoices,
                'payments' => $payments,
            ])
        );
    }

    public function invoice(Request $request): StreamedResponse
    {
        $data = $request->validate(['invoice_id' => ['required', 'integer']]);
        $invoice = Invoice::query()->with(['client', 'matter', 'items'])->findOrFail($data['invoice_id']);
        abort_unless(Gate::forUser($request->user())->allows('view', $invoice), 403);

        return $this->stream(
            $request,
            'invoice',
            $invoice->id,
            $invoice->invoice_number.'.pdf',
            'pdf.invoice',
            $this->baseViewData($request, 'Tax invoice', [
                'invoice' => $invoice,
            ])
        );
    }

    public function paymentReceipt(Request $request): StreamedResponse
    {
        $data = $request->validate(['payment_id' => ['required', 'integer']]);
        $payment = Payment::query()->with(['client', 'allocations.invoice', 'recordedBy:id,name'])->findOrFail($data['payment_id']);
        abort_unless(Gate::forUser($request->user())->allows('view', $payment), 403);

        return $this->stream(
            $request,
            'payment-receipt',
            $payment->id,
            'receipt-'.($payment->receipt_number ?: $payment->payment_number).'.pdf',
            'pdf.payment-receipt',
            $this->baseViewData($request, 'Payment receipt', [
                'payment' => $payment,
            ])
        );
    }

    public function matterHistory(Request $request): StreamedResponse
    {
        $data = $request->validate(['matter_id' => ['required', 'integer']]);
        $matter = Matter::query()->with(['client', 'category'])->findOrFail($data['matter_id']);
        abort_unless(Gate::forUser($request->user())->allows('view', $matter), 403);
        abort_unless(MatterAccess::canViewMatter($request->user(), $matter), 403);

        $events = MatterEvent::forChamber((int) app('current_chamber_id'))
            ->where('matter_id', $matter->id)
            ->orderByDesc('occurred_at')
            ->limit(200)
            ->get();

        return $this->stream(
            $request,
            'matter-history',
            $matter->id,
            'matter-history-'.$matter->matter_number.'.pdf',
            'pdf.matter-history',
            $this->baseViewData($request, 'Matter history', [
                'matter' => $matter,
                'events' => $events,
            ])
        );
    }

    public function taskReport(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->can('reports.view') && $user->can('tasks.view'), 403);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'assignee_id' => ['nullable', 'integer'],
        ]);

        $chamberId = (int) app('current_chamber_id');
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : now()->subDays(30)->startOfDay();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();

        $tasks = Task::forChamber($chamberId)
            ->with(['matter:id,title,matter_number', 'assignee:id,name'])
            ->whereBetween('created_at', [$from, $to])
            ->when($data['assignee_id'] ?? null, fn ($q, $id) => $q->where('assigned_to', $id))
            ->orderByDesc('due_date')
            ->get();

        return $this->stream(
            $request,
            'task-report',
            null,
            'task-report.pdf',
            'pdf.task-report',
            $this->baseViewData($request, 'Task report', [
                'tasks' => $tasks,
                'from' => $from,
                'to' => $to,
            ])
        );
    }

    public function hearingSummary(Request $request): StreamedResponse
    {
        $data = $request->validate(['hearing_id' => ['required', 'integer']]);
        $hearing = Hearing::query()
            ->with(['matter.client', 'court', 'courtCase', 'assignedAdvocate:id,name', 'outcomes'])
            ->findOrFail($data['hearing_id']);
        abort_unless(Gate::forUser($request->user())->allows('view', $hearing), 403);
        if ($hearing->matter) {
            abort_unless(MatterAccess::canViewMatter($request->user(), $hearing->matter), 403);
        }

        return $this->stream(
            $request,
            'hearing-summary',
            $hearing->id,
            'hearing-summary-'.$hearing->id.'.pdf',
            'pdf.hearing-summary',
            $this->baseViewData($request, 'Hearing summary', [
                'hearing' => $hearing,
            ])
        );
    }

    public function generatedDocument(Request $request): StreamedResponse
    {
        $data = $request->validate(['generated_document_id' => ['required', 'integer']]);
        $document = GeneratedDocument::query()
            ->with(['matter.client', 'template:id,name', 'generator:id,name'])
            ->findOrFail($data['generated_document_id']);

        abort_unless($request->user()?->can('documents.view') || Gate::forUser($request->user())->allows('viewAny', \App\Models\DocumentTemplate::class), 403);
        if ($document->matter) {
            abort_unless(MatterAccess::canViewMatter($request->user(), $document->matter), 403);
        }

        $filename = 'draft-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', strtolower($document->title)).'.pdf';

        return $this->stream(
            $request,
            'generated-document',
            $document->id,
            $filename,
            'pdf.generated-document',
            $this->baseViewData($request, $document->title, [
                'document' => $document,
            ])
        );
    }

  /**
   * @param  array<string, mixed>  $extra
   * @return array<string, mixed>
   */
    private function baseViewData(Request $request, string $title, array $extra): array
    {
        $chamberId = (int) app('current_chamber_id');
        $chamber = Chamber::query()->findOrFail($chamberId);
        $fmt = PdfFormatting::class;

        return array_merge($extra, [
            'chamber' => $chamber,
            'reportTitle' => $title,
            'generatedAt' => $fmt::nowLabel(),
            'generatedBy' => $request->user()?->name,
            'fmt' => $fmt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    private function stream(Request $request, string $exportType, ?int $subjectId, string $filename, string $view, array $viewData): StreamedResponse
    {
        $this->auditLogger->logPdfExport($request->user(), $exportType, $subjectId, $request);

        $pdf = Pdf::loadView($view, $viewData)->setPaper('a4');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $filename,
            ['Content-Type' => 'application/pdf']
        );
    }
}