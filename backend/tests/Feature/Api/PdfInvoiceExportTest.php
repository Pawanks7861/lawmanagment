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

class PdfInvoiceExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_invoice_pdf_returns_pdf_for_authorized_user(): void
    {
        $chamber = Chamber::create(['name' => 'Chamber A', 'slug' => 'chamber-a-pdf', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('accounts');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);

        $invoice = Invoice::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'invoice_number' => 'INV-PDF-001',
            'status' => 'finalized',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'outstanding_amount' => 1000,
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $response = $this->get('/api/v1/exports/pdf/invoice?invoice_id='.$invoice->id);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $body = method_exists($response, 'streamedContent') ? $response->streamedContent() : (string) $response->getContent();
        $this->assertStringStartsWith('%PDF', $body);
    }

    public function test_invoice_pdf_for_other_chamber_is_forbidden(): void
    {
        $chamberA = Chamber::create(['name' => 'A', 'slug' => 'a-pdf', 'is_active' => true]);
        $chamberB = Chamber::create(['name' => 'B', 'slug' => 'b-pdf', 'is_active' => true]);

        $userA = User::factory()->create(['current_chamber_id' => $chamberA->id]);
        $userA->assignRole('accounts');
        ChamberMember::create(['chamber_id' => $chamberA->id, 'user_id' => $userA->id, 'status' => 'active']);

        $invoiceB = Invoice::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'invoice_number' => 'INV-OTHER',
            'status' => 'finalized',
            'subtotal' => 500,
            'total_amount' => 500,
            'outstanding_amount' => 500,
        ]);

        app()->instance('current_chamber_id', $chamberA->id);
        Sanctum::actingAs($userA, ['*']);

        $this->get('/api/v1/exports/pdf/invoice?invoice_id='.$invoiceB->id)
            ->assertNotFound();
    }
}