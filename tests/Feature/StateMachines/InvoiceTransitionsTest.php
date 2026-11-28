<?php

namespace Tests\Feature\StateMachines;

use App\Domain\Finance\Enums\InvoiceStatus;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_cannot_void_invoice_with_payments(): void
    {
        [$user, $invoice] = $this->draftFinalizedInvoice();

        $invoice->update([
            'status' => InvoiceStatus::Finalized->value,
            'amount_paid' => '100.00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson("/api/v1/invoices/{$invoice->id}/void", ['reason' => 'Mistake']);

        $response->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state_transition');
    }

    public function test_cannot_finalize_non_draft_invoice(): void
    {
        [$user, $invoice] = $this->draftFinalizedInvoice();
        $invoice->update(['status' => InvoiceStatus::Finalized->value]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson("/api/v1/invoices/{$invoice->id}/finalize");

        $response->assertStatus(409);
    }

    /**
     * @return array{0: User, 1: Invoice}
     */
    private function draftFinalizedInvoice(): array
    {
        $chamber = Chamber::create(['name' => 'SM Chamber', 'slug' => 'sm-chamber', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'is_owner' => true, 'status' => 'active']);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-SM-001',
            'name' => 'Client',
        ]);

        app()->instance('current_chamber_id', $chamber->id);

        $invoice = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'invoice_number' => 'DRAFT-000001',
            'status' => InvoiceStatus::Draft->value,
            'subtotal' => '1000.00',
            'total_amount' => '1000.00',
            'outstanding_amount' => '1000.00',
            'amount_paid' => '0.00',
        ]);

        return [$user, $invoice];
    }
}