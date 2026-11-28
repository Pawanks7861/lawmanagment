<?php

namespace Database\Seeders;

use App\Models\Chamber;
use App\Models\ChamberSetting;
use App\Models\Client;
use App\Models\FeeAgreement;
use App\Models\FeeEntry;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Matter;
use App\Models\MatterExpense;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Services\InvoiceService;
use App\Support\Money;
use Illuminate\Database\Seeder;

/**
 * Demo finance data for Kumar & Associates — not trust accounting.
 */
class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'FinanceDemoSeeder is blocked in production (APP_ENV=production). --force cannot bypass this guard.'
            );
        }

        $chamber = Chamber::query()->where('slug', 'kumar-associates')->first();
        if (! $chamber) {
            return;
        }

        app()->instance('current_chamber_id', $chamber->id);

        $ravi = User::query()->where('email', 'ravi@advocatesuite.test')->first();
        $matter = Matter::forChamber($chamber->id)->orderBy('id')->first();
        $client = $matter?->client_id ? Client::find($matter->client_id) : Client::forChamber($chamber->id)->first();
        $hearing = Hearing::forChamber($chamber->id)->orderBy('scheduled_at')->first();

        ChamberSetting::query()->updateOrCreate(
            ['chamber_id' => $chamber->id, 'group' => 'finance', 'key' => 'currency'],
            ['value' => 'INR']
        );

        ChamberSetting::query()->updateOrCreate(
            ['chamber_id' => $chamber->id, 'group' => 'finance', 'key' => 'tax'],
            ['value' => ['enabled' => true, 'rate' => 18.0, 'label' => 'GST']]
        );

        if (! $matter || ! $client || ! $ravi) {
            return;
        }

        $agreement = FeeAgreement::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Retainer — recovery of trade dues',
            'agreement_type' => 'retainer',
            'amount' => 150000,
            'currency' => 'INR',
            'terms' => 'Monthly professional fees plus hearing appearances.',
            'effective_from' => now()->subMonths(2)->toDateString(),
            'status' => 'active',
        ]);

        FeeEntry::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'hearing_id' => $hearing?->id,
            'fee_agreement_id' => $agreement->id,
            'description' => 'Retainer tranche — November 2026',
            'amount' => 75000,
            'entry_date' => now()->setDate(2026, 11, 10),
            'recorded_by' => $ravi->id,
        ]);

        MatterExpense::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'description' => 'Court filing fees — demo reimbursement',
            'amount' => 3500,
            'expense_date' => now()->setDate(2026, 11, 8),
            'category' => 'court_fees',
            'billable' => true,
            'recorded_by' => $ravi->id,
        ]);

        $draft = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'matter_id' => $matter->id,
            'invoice_number' => 'DRAFT-000099',
            'status' => 'draft',
            'discount_amount' => 0,
            'currency' => 'INR',
        ]);

        InvoiceItem::create([
            'chamber_id' => $chamber->id,
            'invoice_id' => $draft->id,
            'description' => 'Draft — consultation fees (editable)',
            'line_type' => 'professional_fee',
            'quantity' => 1,
            'unit_price' => 15000,
            'amount' => 15000,
            'sort_order' => 0,
        ]);

        $invoiceService = app(InvoiceService::class);

        $final = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'matter_id' => $matter->id,
            'invoice_number' => 'DRAFT-000100',
            'invoice_date' => now()->setDate(2026, 11, 15),
            'due_date' => now()->setDate(2026, 12, 15),
            'status' => 'draft',
            'discount_amount' => 5000,
            'currency' => 'INR',
        ]);

        $final = $invoiceService->recalculateDraft($final, [
            [
                'description' => 'Professional fees — pleadings and conferences',
                'quantity' => '1',
                'unit_price' => '85000',
                'line_type' => 'professional_fee',
            ],
            [
                'description' => 'Reimbursement — court filing fees',
                'quantity' => '1',
                'unit_price' => '3500',
                'line_type' => 'reimbursement',
            ],
            [
                'description' => 'Client advance on account',
                'quantity' => '1',
                'unit_price' => '10000',
                'line_type' => 'client_advance',
            ],
        ], '5000');

        $final = $invoiceService->finalize($final);

        $payment = Payment::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'payment_number' => 'PAY-2026-0001',
            'amount' => 50000,
            'unallocated_amount' => 50000,
            'payment_date' => now()->setDate(2026, 11, 18),
            'payment_method' => 'bank_transfer',
            'reference' => 'UTR-DEMO-88331',
            'recorded_by' => $ravi->id,
        ]);

        PaymentAllocation::create([
            'chamber_id' => $chamber->id,
            'payment_id' => $payment->id,
            'invoice_id' => $final->id,
            'amount' => 50000,
        ]);

        $invoiceService->refreshOutstanding($final->fresh(['paymentAllocations']));

        $payment->update([
            'unallocated_amount' => Money::zero(),
            'receipt_number' => 'RCT-2026-0001',
            'receipt_metadata' => [
                'generated_at' => now()->toIso8601String(),
                'chamber_id' => $chamber->id,
                'payment_id' => $payment->id,
                'currency' => 'INR',
            ],
        ]);

        $draft->update([
            'subtotal' => 15000,
            'total_amount' => 15000,
            'outstanding_amount' => 15000,
            'amount_paid' => 0,
            'tax_amount' => 0,
        ]);
    }
}