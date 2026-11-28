<?php

namespace Tests\Feature\StateMachines;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MatterTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_matter_can_move_open_to_on_hold(): void
    {
        $context = $this->bootMatterContext();
        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/matters/{$context['matter']->id}", [
            'status' => 'on_hold',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'on_hold');
    }

    public function test_closed_matter_requires_reason_to_reopen(): void
    {
        $context = $this->bootMatterContext();
        $context['matter']->update(['status' => 'closed']);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/matters/{$context['matter']->id}", [
            'status' => 'open',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_cannot_jump_closed_to_on_hold(): void
    {
        $context = $this->bootMatterContext();
        $context['matter']->update(['status' => 'closed']);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/matters/{$context['matter']->id}", [
            'status' => 'on_hold',
            'reason' => 'Should not matter',
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('entity', 'matter');
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter}
     */
    private function bootMatterContext(): array
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = Chamber::create(['name' => 'Matter SM', 'slug' => 'matter-sm', 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-M', 'name' => 'C']);
        $category = MatterCategory::create(['chamber_id' => $chamber->id, 'name' => 'Cat', 'slug' => 'cat', 'is_active' => true]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'category_id' => $category->id,
            'matter_number' => 'MAT-TEST-1',
            'title' => 'Matter',
            'status' => 'open',
        ]);

        return ['user' => $user, 'chamber' => $chamber, 'matter' => $matter];
    }
}