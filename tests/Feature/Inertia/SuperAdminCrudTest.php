<?php

namespace Tests\Feature\Inertia;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_and_delete_client(): void
    {
        $this->seed(ProductionSeeder::class);

        $admin = User::query()->where('email', 'admin@advocatesuite.local')->firstOrFail();
        $this->assertTrue((bool) $admin->is_platform_admin);
        $this->assertTrue($admin->can('create', Client::class));

        $this->actingAs($admin)
            ->get('/clients/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Clients/Create'));

        $this->actingAs($admin)
            ->post('/clients', [
                'client_type' => 'individual',
                'name' => 'Ravi Sharma',
                'mobile' => '9876543210',
                'email' => 'ravi@example.com',
                'city' => 'Delhi',
            ])
            ->assertRedirect('/clients');

        $client = Client::query()->where('name', 'Ravi Sharma')->first();
        $this->assertNotNull($client);

        $this->actingAs($admin)
            ->delete('/clients/'.$client->id)
            ->assertRedirect('/clients');

        $this->assertSoftDeleted($client);
    }

    public function test_super_admin_can_view_client_show_page(): void
    {
        $this->seed(ProductionSeeder::class);
        $admin = User::query()->where('email', 'admin@advocatesuite.local')->firstOrFail();

        $this->actingAs($admin)
            ->post('/clients', [
                'client_type' => 'individual',
                'name' => 'Show Client',
                'mobile' => '9000000000',
            ])
            ->assertRedirect('/clients');

        $client = Client::query()->where('name', 'Show Client')->firstOrFail();

        $this->actingAs($admin)
            ->get('/clients/'.$client->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Clients/Show'));
    }

    public function test_super_admin_can_open_all_module_indexes(): void
    {
        $this->seed(ProductionSeeder::class);
        $admin = User::query()->where('email', 'admin@advocatesuite.local')->firstOrFail();

        foreach ([
            '/clients',
            '/matters',
            '/court-cases',
            '/hearings',
            '/hearings/diary',
            '/cause-lists',
            '/deadlines',
            '/tasks',
            '/documents',
            '/fees/invoices',
            '/fees/payments',
            '/team',
            '/reports',
            '/settings',
            '/settings/courts',
            '/settings/roles',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }
}
