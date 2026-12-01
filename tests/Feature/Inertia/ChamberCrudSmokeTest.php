<?php

namespace Tests\Feature\Inertia;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChamberCrudSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_chamber_owner_can_create_and_update_core_records(): void
    {
        [$user] = $this->chamberOwner();

        $this->actingAs($user)
            ->post('/clients', [
                'client_type' => 'individual',
                'name' => 'Ravi Kumar',
                'mobile' => '9999999999',
                'email' => 'ravi@example.com',
                'city' => 'Delhi',
            ])
            ->assertRedirect(route('clients.index'));

        $client = Client::query()->first();
        $this->assertNotNull($client);

        $this->actingAs($user)
            ->put("/clients/{$client->id}", [
                'client_type' => 'individual',
                'name' => 'Ravi K.',
                'mobile' => '9999999999',
                'city' => 'Delhi',
            ])
            ->assertRedirect(route('clients.show', $client));

        $this->actingAs($user)
            ->post('/matters', [
                'title' => 'Property dispute',
                'client_id' => $client->id,
                'description' => 'Initial matter',
                'priority' => 'high',
                'status' => 'open',
            ])
            ->assertRedirect(route('matters.index'));

        $matter = Matter::query()->first();
        $this->assertNotNull($matter);

        $this->actingAs($user)
            ->post('/hearings', [
                'matter_id' => $matter->id,
                'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'hearing_type' => 'mention',
                'courtroom' => '1',
            ])
            ->assertRedirect(route('hearings.index'));

        $this->actingAs($user)
            ->post('/tasks', [
                'title' => 'File vakalatnama',
                'matter_id' => $matter->id,
                'priority' => 'high',
                'status' => 'pending',
                'due_date' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('counts')
                ->has('upcomingHearings')
                ->has('recentActivities')
                ->has('caseStatusOverview')
                ->has('feesSummary')
            );
    }

    /**
     * @return array{0: User, 1: Chamber}
     */
    private function chamberOwner(): array
    {
        $chamber = Chamber::create([
            'name' => 'CRUD Chamber',
            'slug' => 'crud-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => false,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $user->assignRole('chamber_owner');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'designation' => 'Owner',
            'is_owner' => true,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [$user, $chamber];
    }
}
