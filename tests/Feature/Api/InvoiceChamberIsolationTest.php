<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceChamberIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_chamber_a_cannot_view_chamber_b_invoice(): void
    {
        $chamberA = Chamber::create(['name' => 'Chamber A', 'slug' => 'chamber-a-inv', 'is_active' => true]);
        $chamberB = Chamber::create(['name' => 'Chamber B', 'slug' => 'chamber-b-inv', 'is_active' => true]);

        $userA = User::factory()->create(['current_chamber_id' => $chamberA->id]);
        $userA->assignRole('accounts');
        ChamberMember::create(['chamber_id' => $chamberA->id, 'user_id' => $userA->id, 'status' => 'active']);

        $invoiceB = Invoice::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'invoice_number' => 'INV-2026-0001',
            'status' => 'finalized',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'outstanding_amount' => 1000,
        ]);

        Invoice::withoutGlobalScopes()->create([
            'chamber_id' => $chamberA->id,
            'invoice_number' => 'INV-2026-0002',
            'status' => 'draft',
            'subtotal' => 500,
            'total_amount' => 500,
            'outstanding_amount' => 500,
        ]);

        app()->instance('current_chamber_id', $chamberA->id);
        Sanctum::actingAs($userA, ['*']);

        $this->getJson('/api/v1/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/invoices/'.$invoiceB->id)
            ->assertNotFound();
    }
}