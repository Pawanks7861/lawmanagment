<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PdfExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfExportController extends Controller
{
    public function __construct(private readonly PdfExportService $exports) {}

    public function caseSummary(Request $request): StreamedResponse
    {
        return $this->exports->caseSummary($request);
    }

    public function hearingSchedule(Request $request): StreamedResponse
    {
        return $this->exports->hearingSchedule($request);
    }

    public function dailyCauseList(Request $request): StreamedResponse
    {
        return $this->exports->dailyCauseList($request);
    }

    public function courtDiary(Request $request): StreamedResponse
    {
        return $this->exports->courtDiary($request);
    }

    public function clientStatement(Request $request): StreamedResponse
    {
        return $this->exports->clientStatement($request);
    }

    public function invoice(Request $request): StreamedResponse
    {
        return $this->exports->invoice($request);
    }

    public function paymentReceipt(Request $request): StreamedResponse
    {
        return $this->exports->paymentReceipt($request);
    }

    public function matterHistory(Request $request): StreamedResponse
    {
        return $this->exports->matterHistory($request);
    }

    public function taskReport(Request $request): StreamedResponse
    {
        return $this->exports->taskReport($request);
    }

    public function hearingSummary(Request $request): StreamedResponse
    {
        return $this->exports->hearingSummary($request);
    }

    public function generatedDocument(Request $request): StreamedResponse
    {
        return $this->exports->generatedDocument($request);
    }

    public function legacyAlias(Request $request): StreamedResponse|RedirectResponse
    {
        $type = $request->string('type')->toString();
        $idParam = $request->query('id');

        return match ($type) {
            'case-summary' => $this->exports->caseSummary($request->merge(['court_case_id' => $idParam ?? $request->query('court_case_id')])),
            'hearing-schedule' => $this->exports->hearingSchedule($request),
            'daily-cause-list' => $this->exports->dailyCauseList($request->merge(['date' => $request->query('date') ?? now()->toDateString()])),
            'court-diary' => $this->exports->courtDiary($request),
            'client-statement' => $this->exports->clientStatement($request->merge(['client_id' => $idParam ?? $request->query('client_id')])),
            'invoice' => $this->exports->invoice($request->merge(['invoice_id' => $idParam ?? $request->query('invoice_id')])),
            'payment-receipt' => $this->exports->paymentReceipt($request->merge(['payment_id' => $idParam ?? $request->query('payment_id')])),
            'matter-history' => $this->exports->matterHistory($request->merge(['matter_id' => $idParam ?? $request->query('matter_id')])),
            'task-report' => $this->exports->taskReport($request),
            'hearing-summary' => $this->exports->hearingSummary($request->merge(['hearing_id' => $idParam ?? $request->query('hearing_id')])),
            default => abort(422, 'Unknown PDF export type.'),
        };
    }
}