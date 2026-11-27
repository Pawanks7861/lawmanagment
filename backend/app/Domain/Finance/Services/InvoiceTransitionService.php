<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Enums\InvoiceStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\Invoice;

class InvoiceTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'draft' => ['finalized', 'void'],
        'finalized' => ['partially_paid', 'paid', 'void'],
        'partially_paid' => ['partially_paid', 'paid', 'void'],
        'paid' => ['paid'],
        'void' => [],
    ];

    public function transition(Invoice $invoice, InvoiceStatus $to, TransitionContext $context): Invoice
    {
        $from = $this->currentStatus($invoice);

        if ($from === $to) {
            return $invoice;
        }

        AssertTransition::assert('invoice', $from->value, $to->value, self::MAP);

        $invoice->update(['status' => $to->value]);

        $this->recordStateTransition($invoice, 'status', $from->value, $to->value, $context);

        return $invoice->fresh();
    }

    public function assertCanTransition(Invoice $invoice, InvoiceStatus $to): void
    {
        $from = $this->currentStatus($invoice);
        AssertTransition::assert('invoice', $from->value, $to->value, self::MAP);
    }

    /** @return list<string> */
    public function allowedNext(Invoice $invoice): array
    {
        return self::MAP[$this->currentStatus($invoice)->value] ?? [];
    }

    public function currentStatus(Invoice $invoice): InvoiceStatus
    {
        $raw = $invoice->status;

        return $raw instanceof InvoiceStatus
            ? $raw
            : InvoiceStatus::from((string) $raw);
    }
}