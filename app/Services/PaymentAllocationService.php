<?php

namespace App\Services;

use App\Domain\Finance\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentAllocationService
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    /**
     * @param  array<int, array{invoice_id: int, amount: string|float}>  $allocations
     */
    public function allocate(Payment $payment, array $allocations): Payment
    {
        return DB::transaction(function () use ($payment, $allocations) {
            $paymentAmount = Money::normalize((string) $payment->amount);
            $running = Money::zero();

            foreach ($allocations as $row) {
                $amount = Money::normalize((string) $row['amount']);
                if (! Money::isPositive($amount)) {
                    continue;
                }

                /** @var Invoice $invoice */
                $invoice = Invoice::query()->findOrFail($row['invoice_id']);

                if ($invoice->chamber_id !== $payment->chamber_id) {
                    throw new InvalidArgumentException('Invoice must belong to the same chamber.');
                }

                $status = $invoice->status instanceof InvoiceStatus
                    ? $invoice->status
                    : InvoiceStatus::from((string) $invoice->status);

                if (! in_array($status, [InvoiceStatus::Finalized, InvoiceStatus::PartiallyPaid, InvoiceStatus::Paid], true)) {
                    throw new InvalidArgumentException('Payments can only be allocated to finalized invoices.');
                }

                $outstanding = Money::normalize((string) $invoice->outstanding_amount);
                if (Money::compare($amount, $outstanding) > 0) {
                    throw new InvalidArgumentException('Allocation exceeds invoice outstanding balance.');
                }

                PaymentAllocation::create([
                    'chamber_id' => $payment->chamber_id,
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                ]);

                $this->invoiceService->refreshOutstanding($invoice->fresh(['paymentAllocations']));
                $running = Money::add($running, $amount);
            }

            if (Money::compare($running, $paymentAmount) > 0) {
                throw new InvalidArgumentException('Total allocations exceed payment amount.');
            }

            $unallocated = Money::subtract($paymentAmount, $running);
            $payment->update([
                'unallocated_amount' => $unallocated,
                'receipt_metadata' => $this->buildReceiptMetadata($payment, $allocations),
            ]);

            if (! $payment->receipt_number) {
                $payment->update([
                    'receipt_number' => $this->nextReceiptNumber($payment->chamber_id),
                ]);
            }

            return $payment->fresh(['allocations.invoice', 'client']);
        });
    }

    public function nextPaymentNumber(int $chamberId): string
    {
        $year = now()->format('Y');
        $count = Payment::forChamber($chamberId)->count() + 1;

        return sprintf('PAY-%s-%04d', $year, $count);
    }

    private function nextReceiptNumber(int $chamberId): string
    {
        $year = now()->format('Y');
        $count = Payment::forChamber($chamberId)->whereNotNull('receipt_number')->count() + 1;

        return sprintf('RCT-%s-%04d', $year, $count);
    }

    /**
     * @param  array<int, array{invoice_id: int, amount: string|float}>  $allocations
     * @return array<string, mixed>
     */
    private function buildReceiptMetadata(Payment $payment, array $allocations): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'chamber_id' => $payment->chamber_id,
            'payment_id' => $payment->id,
            'currency' => 'INR',
            'allocations' => collect($allocations)->map(fn ($row) => [
                'invoice_id' => $row['invoice_id'],
                'amount' => Money::normalize((string) $row['amount']),
            ])->values()->all(),
        ];
    }
}