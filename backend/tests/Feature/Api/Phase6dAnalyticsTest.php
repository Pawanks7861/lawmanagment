<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\Payment;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6dAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter, otherChamber: Chamber}
     */
    protected function bootContext(): array
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = Chamber::create([
            'name' => 'Analytics Chamber',
            'slug' => 'analytics-'.uniqid(),
            'is_active' => true,
        ]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-A6D-001',
            'name' => 'Analytics Client',
        ]);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => 'Civil',
            'slug' => 'civil-a6d',
            'is_active' => true,
        ]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-A6D-001',
            'title' => 'Analytics matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'assigned_advocate_id' => $user->id,
            'status' => 'open',
        ]);

        $otherChamber = Chamber::create([
            'name' => 'Other Chamber',
            'slug' => 'other-'.uniqid(),
            'is_active' => true,
        ]);

        Sanctum::actingAs($user, ['*']);

        return compact('user', 'chamber', 'matter', 'otherChamber');
    }

    public function test_dashboard_analytics_are_chamber_scoped(): void
    {
        ['user' => $user, 'chamber' => $chamber, 'matter' => $matter, 'otherChamber' => $other] = $this->bootContext();

        Hearing::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Today hearing',
            'scheduled_at' => now()->addHours(2),
            'status' => 'scheduled',
            'assigned_advocate_id' => $user->id,
            'preparation_status' => 'not_started',
        ]);

        Matter::create([
            'chamber_id' => $other->id,
            'matter_number' => 'MAT-OTHER',
            'title' => 'Leak matter',
            'client_id' => Client::create([
                'chamber_id' => $other->id,
                'client_number' => 'CL-OTHER',
                'name' => 'Other Client',
            ])->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/dashboard/analytics')->assertOk();
        $data = $response->json('data');

        $this->assertSame(1, $data['matters']['total']);
        $this->assertSame(1, $data['matters']['active']);
        $this->assertGreaterThanOrEqual(1, $data['court_operations']['todays_hearings'] + $data['court_operations']['upcoming_hearings']);
        $this->assertArrayHasKey('disclaimer', $data['financial']);
    }

    public function test_court_diary_lists_only_chamber_hearings_for_date(): void
    {
        ['user' => $user, 'chamber' => $chamber, 'matter' => $matter] = $this->bootContext();
        $date = now(config('app.timezone'))->toDateString();

        Hearing::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Diary hearing',
            'scheduled_at' => now(config('app.timezone'))->setTime(11, 0)->utc(),
            'status' => 'scheduled',
            'assigned_advocate_id' => $user->id,
            'item_number' => '12',
        ]);

        $this->getJson('/api/v1/hearings/diary?date='.$date)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.item_number', '12')
            ->assertJsonPath('data.0.case_title', 'Analytics matter');
    }

    public function test_inactive_matters_and_team_productivity_respect_permissions(): void
    {
        ['user' => $user, 'chamber' => $chamber, 'matter' => $matter] = $this->bootContext();

        $matter->forceFill(['updated_at' => now()->subDays(45)])->save();

        Task::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Overdue follow-up',
            'status' => 'pending',
            'assigned_to' => $user->id,
            'due_date' => now()->subDays(3)->toDateString(),
        ]);

        $this->getJson('/api/v1/reports/inactive-matters')
            ->assertOk()
            ->assertJsonPath('data.report', 'inactive_matters');

        $this->getJson('/api/v1/reports/overdue-tasks')
            ->assertOk()
            ->assertJsonPath('data.report', 'overdue_tasks');

        $this->getJson('/api/v1/team/productivity')
            ->assertOk()
            ->assertJsonPath('meta.scope', 'chamber')
            ->assertJsonFragment(['advocate_id' => $user->id]);
    }

    public function test_financial_reports_use_money_values_and_exports_authorize(): void
    {
        ['chamber' => $chamber, 'matter' => $matter] = $this->bootContext();
        $clientId = $matter->client_id;

        $invoice = Invoice::create([
            'chamber_id' => $chamber->id,
            'client_id' => $clientId,
            'matter_id' => $matter->id,
            'invoice_number' => 'INV-A6D-1',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'finalized',
            'subtotal' => '1000.00',
            'tax_amount' => '0.00',
            'total_amount' => '1000.00',
            'amount_paid' => '250.00',
            'outstanding_amount' => '750.00',
        ]);

        Payment::create([
            'chamber_id' => $chamber->id,
            'client_id' => $clientId,
            'amount' => '250.00',
            'payment_date' => now()->toDateString(),
            'method' => 'upi',
            'reference' => 'PAY-A6D',
        ]);

        $this->getJson('/api/v1/reports/invoice-register')
            ->assertOk()
            ->assertJsonFragment(['invoice_number' => 'INV-A6D-1', 'outstanding_amount' => '750.00']);

        $this->getJson('/api/v1/reports/monthly-income-summary')
            ->assertOk()
            ->assertJsonPath('data.report', 'monthly_income_summary');

        $export = $this->get('/api/v1/reports/invoice-register/export')->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('content-type'));

        $this->get('/api/v1/exports/pdf/court-diary?date='.now()->toDateString())
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertNotNull($invoice->id);
    }

    public function test_junior_cannot_view_reports_without_permission(): void
    {
        $this->bootContext();
        $junior = User::factory()->create();
        $junior->assignRole('junior_advocate');
        $chamberId = (int) app('current_chamber_id');
        $junior->update(['current_chamber_id' => $chamberId]);
        ChamberMember::create([
            'chamber_id' => $chamberId,
            'user_id' => $junior->id,
            'status' => 'active',
        ]);
        Sanctum::actingAs($junior, ['*']);

        $this->getJson('/api/v1/reports/invoice-register')->assertForbidden();
    }

    public function test_large_diary_paginates(): void
    {
        ['user' => $user, 'chamber' => $chamber, 'matter' => $matter] = $this->bootContext();
        $base = now(config('app.timezone'))->startOfDay();

        for ($i = 0; $i < 12; $i++) {
            Hearing::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'title' => 'Bulk '.$i,
                'scheduled_at' => $base->copy()->addMinutes(30 + $i)->utc(),
                'status' => 'scheduled',
                'assigned_advocate_id' => $user->id,
            ]);
        }

        $this->getJson('/api/v1/hearings/diary?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.total', 12)
            ->assertJsonCount(5, 'data');
    }
}
