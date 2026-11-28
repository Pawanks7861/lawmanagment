<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoicePaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{0: Chamber, 1: User, 2: Client}
     */
    private function actingOwnerWithClient(): array
    {
        $chamber = Chamber::create([
            'name' => 'Workflow Chamber',
            'slug' => 'workflow-chamber-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'owner-workflow-'.uniqid().'@advocatesuite.test',
            'status' => 'active',
            'current_chamber_id' => $chamber->id,
        ]);
        $user->assignRole('chamber_owner');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'is_owner' => true,
            'status' => 'active',
        ]);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-WF-'.uniqid(),
            'client_type' => 'individual',
            'name' => 'Workflow Client',
            'onboarding_status' => 'active',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        return [$chamber, $user, $client];
    }

    public function test_create_finalize_and_record_partial_then_full_payment(): void
    {
        [, , $client] = $this->actingOwnerWithClient();

        $create = $this->postJson('/api/v1/invoices', [
            'client_id' => $client->id,
            'invoice_date' => '2026-11-27',
            'due_date' => '2026-12-27',
            'discount_amount' => 0,
            'tax_amount' => 0,
            'items' => [
                [
                    'description' => 'Consultation fee',
                    'quantity' => 1,
                    'unit_price' => 25000,
                    'line_type' => 'professional_fee',
                ],
            ],
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total_amount', '25000.00');

        $invoiceId = $create->json('data.id');

        $this->postJson("/api/v1/invoices/{$invoiceId}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');

        $this->postJson('/api/v1/payments', [
            'client_id' => $client->id,
            'amount' => 10000,
            'payment_date' => '2026-11-27',
            'payment_method' => 'upi',
            'allocations' => [
                ['invoice_id' => $invoiceId, 'amount' => 10000],
            ],
        ])->assertCreated();

        $this->getJson("/api/v1/invoices/{$invoiceId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_paid')
            ->assertJsonPath('data.amount_paid', '10000.00')
            ->assertJsonPath('data.outstanding_amount', '15000.00');

        $this->postJson('/api/v1/payments', [
            'client_id' => $client->id,
            'amount' => 15000,
            'payment_date' => '2026-11-28',
            'payment_method' => 'cash',
            'allocations' => [
                ['invoice_id' => $invoiceId, 'amount' => 15000],
            ],
        ])->assertCreated();

        $this->getJson("/api/v1/invoices/{$invoiceId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.outstanding_amount', '0.00');
    }

    public function test_rejects_overpayment_and_draft_payment(): void
    {
        [$chamber, , $client] = $this->actingOwnerWithClient();

        $draft = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'invoice_number' => 'DRAFT-WF-1',
            'status' => 'draft',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'amount_paid' => 0,
            'outstanding_amount' => 5000,
            'currency' => 'INR',
        ]);

        $this->postJson('/api/v1/payments', [
            'client_id' => $client->id,
            'amount' => 1000,
            'allocations' => [
                ['invoice_id' => $draft->id, 'amount' => 1000],
            ],
        ])->assertStatus(422);

        $finalized = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'invoice_number' => 'INV-WF-1',
            'status' => 'finalized',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'amount_paid' => 0,
            'outstanding_amount' => 5000,
            'currency' => 'INR',
            'finalized_at' => now(),
        ]);

        $this->postJson('/api/v1/payments', [
            'client_id' => $client->id,
            'amount' => 6000,
            'allocations' => [
                ['invoice_id' => $finalized->id, 'amount' => 6000],
            ],
        ])->assertStatus(422);
    }

    public function test_rejects_editing_finalized_invoice(): void
    {
        [$chamber, , $client] = $this->actingOwnerWithClient();

        $invoice = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'invoice_number' => 'INV-WF-EDIT',
            'status' => 'finalized',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'amount_paid' => 0,
            'outstanding_amount' => 1000,
            'currency' => 'INR',
            'finalized_at' => now(),
        ]);

        $this->putJson("/api/v1/invoices/{$invoice->id}", [
            'notes' => 'Should not update',
            'items' => [
                [
                    'description' => 'Tampered line',
                    'quantity' => 1,
                    'unit_price' => 999,
                    'line_type' => 'professional_fee',
                ],
            ],
        ])->assertForbidden();
    }
}
