<?php

namespace Tests\Feature\StateMachines;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\FeeAgreement;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeeAgreementTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_draft_can_activate(): void
    {
        $context = $this->bootContext();
        $agreement = FeeAgreement::create([
            'chamber_id' => $context['chamber']->id,
            'matter_id' => $context['matter']->id,
            'agreement_type' => 'fixed',
            'status' => 'draft',
        ]);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/fee-agreements/{$agreement->id}", [
            'status' => 'active',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_terminated_agreement_cannot_reactivate(): void
    {
        $context = $this->bootContext();
        $agreement = FeeAgreement::create([
            'chamber_id' => $context['chamber']->id,
            'matter_id' => $context['matter']->id,
            'agreement_type' => 'fixed',
            'status' => 'terminated',
        ]);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/fee-agreements/{$agreement->id}", [
            'status' => 'active',
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('entity', 'fee_agreement');
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter}
     */
    private function bootContext(): array
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = Chamber::create(['name' => 'Fee SM', 'slug' => 'fee-sm', 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-F', 'name' => 'C']);
        $category = MatterCategory::create(['chamber_id' => $chamber->id, 'name' => 'Cat', 'slug' => 'cat-f', 'is_active' => true]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'category_id' => $category->id,
            'matter_number' => 'MAT-F-1',
            'title' => 'Matter',
            'status' => 'open',
        ]);

        return ['user' => $user, 'chamber' => $chamber, 'matter' => $matter];
    }
}