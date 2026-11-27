<?php

namespace App\Services;

use App\Domain\Finance\Enums\InvoiceStatus;
use App\Domain\Finance\Services\InvoiceTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Exceptions\InvalidStateTransitionException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Chamber billing — not compliant trust accounting; for office invoicing only.
 */
class InvoiceService
{
    public function __construct(
        private readonly ChamberFinanceSettings $financeSettings,
        private readonly InvoiceTransitionService $transitions,
    ) {}

    public function nextDraftNumber(int $chamberId): string
    {
        $count = Invoice::forChamber($chamberId)->withTrashed()->count() + 1;

        return sprintf('DRAFT-%06d', $count);
    }

    public function nextFinalNumber(int $chamberId): string
    {
        $year = now()->format('Y');
        $prefix = "INV-{$year}-";
        $latest = Invoice::forChamber($chamberId)
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }

    /**
     * @param  array<int, array{description: string, quantity?: string|float, unit_price: string|float, line_type?: string, sort_order?: int}>  $items
     */
    public function recalculateDraft(Invoice $invoice, array $items, ?string $discountAmount = null, ?string $taxAmount = null): Invoice
    {
        if ($this->transitions->currentStatus($invoice) !== InvoiceStatus::Draft) {
            throw new InvalidStateTransitionException(
                current: $this->transitions->currentStatus($invoice)->value,
                target: InvoiceStatus::Draft->value,
                entity: 'invoice',
                message: 'Only draft invoices can be recalculated.',
            );
        }

        return DB::transaction(function () use ($invoice, $items, $discountAmount, $taxAmount) {
            $invoice->items()->delete();

            $subtotal = Money::zero();
            foreach ($items as $index => $row) {
                $qty = Money::normalize(isset($row['quantity']) ? (string) $row['quantity'] : '1');
                $unit = Money::normalize((string) $row['unit_price']);
                $lineAmount = Money::multiply($qty, $unit);
                $subtotal = Money::add($subtotal, $lineAmount);

                InvoiceItem::create([
                    'chamber_id' => $invoice->chamber_id,
                    'invoice_id' => $invoice->id,
                    'description' => $row['description'],
                    'line_type' => $row['line_type'] ?? 'professional_fee',
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'amount' => $lineAmount,
                    'sort_order' => $row['sort_order'] ?? $index,
                ]);
            }

            $discount = Money::normalize($discountAmount ?? $invoice->discount_amount ?? '0');
            $taxable = Money::subtract($subtotal, $discount);
            if (Money::compare($taxable, Money::zero()) < 0) {
                $taxable = Money::zero();
            }

            $tax = $taxAmount !== null
                ? Money::normalize($taxAmount)
                : $this->resolveTaxAmount($invoice->chamber_id, $taxable);

            $total = Money::add($taxable, $tax);

            $invoice->update([
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'outstanding_amount' => $total,
                'amount_paid' => Money::zero(),
                'currency' => $this->financeSettings->currency($invoice->chamber_id),
            ]);

            return $invoice->fresh(['items', 'client', 'matter']);
        });
    }

    public function finalize(Invoice $invoice, ?string $taxAmount = null, ?int $userId = null): Invoice
    {
        if ($this->transitions->currentStatus($invoice) !== InvoiceStatus::Draft) {
            throw new InvalidStateTransitionException(
                current: $this->transitions->currentStatus($invoice)->value,
                target: InvoiceStatus::Finalized->value,
                entity: 'invoice',
                message: 'Invoice is not in draft status.',
            );
        }

        if ($invoice->items()->count() === 0) {
            throw new InvalidStateTransitionException(
                current: InvoiceStatus::Draft->value,
                target: InvoiceStatus::Finalized->value,
                entity: 'invoice',
                message: 'Invoice must have at least one line item.',
            );
        }

        return DB::transaction(function () use ($invoice, $taxAmount, $userId) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $items = $locked->items->map(fn (InvoiceItem $item) => [
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'line_type' => $item->line_type,
                'sort_order' => $item->sort_order,
            ])->all();

            $this->recalculateDraft(
                $locked,
                $items,
                (string) $locked->discount_amount,
                $taxAmount
            );

            $context = TransitionContext::fromRequest($userId, 'invoice.finalize');

            $this->transitions->transition($locked, InvoiceStatus::Finalized, $context);

            $locked->update([
                'invoice_number' => $this->nextFinalNumber($locked->chamber_id),
                'finalized_at' => now(),
                'invoice_date' => $locked->invoice_date ?? now()->toDateString(),
            ]);

            return $locked->fresh(['items', 'client', 'matter', 'paymentAllocations']);
        });
    }

    public function void(Invoice $invoice, string $reason, ?int $userId = null): Invoice
    {
        $current = $this->transitions->currentStatus($invoice);

        if ($current === InvoiceStatus::Void) {
            throw new InvalidStateTransitionException(
                current: InvoiceStatus::Void->value,
                target: InvoiceStatus::Void->value,
                entity: 'invoice',
                message: 'Invoice is already void.',
            );
        }

        if (Money::compare((string) $invoice->amount_paid, Money::zero()) > 0) {
            throw new InvalidStateTransitionException(
                current: $current->value,
                target: InvoiceStatus::Void->value,
                entity: 'invoice',
                message: 'Cannot void an invoice with recorded payments.',
            );
        }

        return DB::transaction(function () use ($invoice, $reason, $userId) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $context = new TransitionContext(userId: $userId, reason: $reason, source: 'invoice.void');

            $this->transitions->transition($locked, InvoiceStatus::Void, $context);

            $locked->update([
                'void_reason' => $reason,
                'voided_at' => now(),
                'outstanding_amount' => Money::zero(),
            ]);

            return $locked->fresh();
        });
    }

    public function refreshOutstanding(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $allocated = Money::zero();
            foreach ($locked->paymentAllocations as $allocation) {
                $allocated = Money::add($allocated, (string) $allocation->amount);
            }

            $total = Money::normalize((string) $locked->total_amount);
            $outstanding = Money::subtract($total, $allocated);
            if (Money::compare($outstanding, Money::zero()) < 0) {
                $outstanding = Money::zero();
            }

            $current = $this->transitions->currentStatus($locked);
            $next = $current;

            if (in_array($current, [InvoiceStatus::Finalized, InvoiceStatus::PartiallyPaid], true)) {
                if (Money::compare($outstanding, Money::zero()) === 0 && Money::compare($total, Money::zero()) > 0) {
                    $next = InvoiceStatus::Paid;
                } elseif (Money::compare($allocated, Money::zero()) > 0) {
                    $next = InvoiceStatus::PartiallyPaid;
                } elseif ($current === InvoiceStatus::Finalized) {
                    $next = InvoiceStatus::Finalized;
                }
            }

            if ($next !== $current) {
                $this->transitions->transition(
                    $locked,
                    $next,
                    new TransitionContext(source: 'payment.allocation')
                );
            }

            $locked->update([
                'amount_paid' => $allocated,
                'outstanding_amount' => $outstanding,
            ]);
        });
    }

    private function resolveTaxAmount(int $chamberId, string $taxableBase): string
    {
        $tax = $this->financeSettings->tax($chamberId);
        if (! $tax['enabled'] || ! Money::isPositive($taxableBase)) {
            return Money::zero();
        }

        return Money::percentOf($taxableBase, $tax['rate']);
    }
}