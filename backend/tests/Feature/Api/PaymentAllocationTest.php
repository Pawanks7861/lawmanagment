<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentAllocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_payment_allocation_updates_invoice_outstanding(): void
    {
        $chamber = Chamber::create(['name' => 'Pay Chamber', 'slug' => 'pay-chamber', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'is_owner' => true, 'status' => 'active']);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-2026-0200',
            'name' => 'Payer Client',
        ]);

        app()->instance('current_chamber_id', $chamber->id);

        $invoice = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'invoice_number' => 'DRAFT-0001',
            'status' => 'draft',
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->recalculateDraft($invoice, [
            ['description' => 'Fees', 'quantity' => '1', 'unit_price' => '100000'],
        ]);
        $invoice = $invoiceService->finalize($invoice, '0');

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/payments', [
            'client_id' => $client->id,
            'amount' => 40000,
            'payment_method' => 'cash',
            'allocations' => [
                ['invoice_id' => $invoice->id, 'amount' => 40000],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.unallocated_amount', '0.00')
            ->assertJsonPath('data.receipt_number', fn ($value) => is_string($value) && str_starts_with($value, 'RCT-'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'amount_paid' => 40000,
            'outstanding_amount' => 60000,
            'status' => 'partially_paid',
        ]);
    }
}