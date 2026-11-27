<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\ChamberSetting;
use App\Models\Client;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_invoice_finalize_calculates_discount_and_configurable_tax(): void
    {
        $chamber = Chamber::create(['name' => 'Finance Chamber', 'slug' => 'finance-chamber', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'is_owner' => true, 'status' => 'active']);

        ChamberSetting::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'group' => 'finance',
            'key' => 'tax',
            'value' => ['enabled' => true, 'rate' => 18, 'label' => 'GST'],
        ]);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-2026-0099',
            'name' => 'Demo Client',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/invoices', [
            'client_id' => $client->id,
            'discount_amount' => 1000,
            'items' => [
                [
                    'description' => 'Professional fees',
                    'quantity' => 2,
                    'unit_price' => 25000,
                    'line_type' => 'professional_fee',
                ],
                [
                    'description' => 'Travel reimbursement',
                    'quantity' => 1,
                    'unit_price' => 1500,
                    'line_type' => 'reimbursement',
                ],
            ],
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.subtotal', '51500.00')
            ->assertJsonPath('data.discount_amount', '1000.00')
            ->assertJsonPath('data.tax_amount', '9090.00')
            ->assertJsonPath('data.total_amount', '59590.00');

        $invoiceId = $create->json('data.id');

        $finalize = $this->postJson("/api/v1/invoices/{$invoiceId}/finalize");
        $finalize->assertOk()
            ->assertJsonPath('data.status', 'finalized')
            ->assertJsonPath('data.total_amount', '59590.00')
            ->assertJsonPath('data.outstanding_amount', '59590.00');

        $this->assertStringStartsWith('INV-', $finalize->json('data.invoice_number'));
    }

    public function test_manual_tax_override_on_finalize(): void
    {
        $chamber = Chamber::create(['name' => 'No Tax Chamber', 'slug' => 'no-tax', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('accounts');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-2026-0100',
            'name' => 'No Tax Client',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/invoices', [
            'client_id' => $client->id,
            'items' => [
                ['description' => 'Fixed fee', 'quantity' => 1, 'unit_price' => 10000],
            ],
        ])->assertCreated();

        $invoiceId = $create->json('data.id');

        $this->postJson("/api/v1/invoices/{$invoiceId}/finalize", ['tax_amount' => 0])
            ->assertOk()
            ->assertJsonPath('data.tax_amount', '0.00')
            ->assertJsonPath('data.total_amount', '10000.00');

        $expected = Money::subtract('10000', '0');
        $this->assertSame('10000.00', $expected);
    }
}