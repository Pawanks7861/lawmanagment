<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\CourtCase;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourtCasePartyTest extends TestCase
{
    use RefreshDatabase;

    public function test_party_crud_on_court_case(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $chamber = Chamber::create(['name' => 'P', 'slug' => 'p-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id, 'status' => 'active']);
        $user->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'is_owner' => true,
            'status' => 'active',
        ]);
        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-P',
            'client_type' => 'individual',
            'name' => 'Client',
            'onboarding_status' => 'active',
        ]);
        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-P',
            'title' => 'Matter',
            'client_id' => $client->id,
            'status' => 'open',
        ]);
        $case = CourtCase::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'case_number' => 'CS-P-1',
            'status' => 'active',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $created = $this->postJson('/api/v1/court-cases/'.$case->id.'/parties', [
            'party_name' => 'Ramesh Respondent',
            'side' => 'respondent',
            'advocate_name' => 'Adv. Opposite',
        ])->assertCreated()
            ->assertJsonPath('data.side', 'respondent');

        $partyId = $created->json('data.id');

        $this->getJson('/api/v1/court-cases/'.$case->id.'/parties')
            ->assertOk()
            ->assertJsonPath('data.0.party.name', 'Ramesh Respondent');

        $this->deleteJson('/api/v1/court-cases/'.$case->id.'/parties/'.$partyId)
            ->assertOk();

        $this->assertDatabaseMissing('court_case_parties', ['id' => $partyId]);
    }
}
