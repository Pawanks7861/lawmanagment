<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\CourtCase;
use App\Models\CourtCaseExternalLink;
use App\Models\CourtSyncProposal;
use App\Models\Hearing;
use App\Models\IntegrationConnection;
use App\Models\Matter;
use App\Models\User;
use App\Notifications\CourtUpdateReviewRequired;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourtIntegrationPhase6aTest extends TestCase
{
    use RefreshDatabase;

    private Chamber $chamber;

    private User $owner;

    private CourtCase $case;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->chamber = Chamber::create(['name' => 'Int', 'slug' => 'int-'.uniqid(), 'is_active' => true]);
        $this->owner = User::factory()->create([
            'current_chamber_id' => $this->chamber->id,
            'status' => 'active',
        ]);
        $this->owner->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $this->chamber->id,
            'user_id' => $this->owner->id,
            'is_owner' => true,
            'status' => 'active',
        ]);
        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $this->chamber->id,
            'client_number' => 'CL-I',
            'client_type' => 'individual',
            'name' => 'Integration Client',
            'onboarding_status' => 'active',
        ]);
        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $this->chamber->id,
            'matter_number' => 'MAT-I',
            'title' => 'Integration matter',
            'client_id' => $client->id,
            'status' => 'open',
        ]);
        $this->case = CourtCase::withoutGlobalScopes()->create([
            'chamber_id' => $this->chamber->id,
            'matter_id' => $matter->id,
            'case_number' => 'CS/148/2026',
            'cnr_number' => 'MOCK01234567890123',
            'title' => 'Local title',
            'status' => 'active',
        ]);

        app()->instance('current_chamber_id', $this->chamber->id);
        Sanctum::actingAs($this->owner, ['*']);
    }

    public function test_manual_provider_test_and_catalog(): void
    {
        $this->getJson('/api/v1/integrations/catalog')
            ->assertOk()
            ->assertJsonFragment(['key' => 'manual'])
            ->assertJsonFragment(['key' => 'mock']);

        $created = $this->postJson('/api/v1/integrations', [
            'provider' => 'manual',
            'name' => 'Manual fallback',
        ])->assertCreated()
            ->assertJsonPath('data.provider', 'manual')
            ->assertJsonMissingPath('data.credentials');

        $this->postJson('/api/v1/integrations/'.$created->json('data.id').'/test')
            ->assertOk()
            ->assertJsonPath('data.status', 'connected')
            ->assertJsonPath('meta.connected', true);
    }

    public function test_file_import_provider_does_not_remote_sync(): void
    {
        $conn = $this->postJson('/api/v1/integrations', ['provider' => 'file_import'])->assertCreated();
        $this->postJson('/api/v1/integrations/'.$conn->json('data.id').'/test')->assertOk();

        $link = CourtCaseExternalLink::create([
            'chamber_id' => $this->chamber->id,
            'court_case_id' => $this->case->id,
            'integration_connection_id' => $conn->json('data.id'),
            'external_id' => 'FILE-1',
            'linked_by' => $this->owner->id,
        ]);

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync', [
            'court_case_external_link_id' => $link->id,
        ])->assertStatus(422);
    }

    public function test_mock_link_sync_accept_reject_and_isolation(): void
    {
        Notification::fake();

        $conn = $this->postJson('/api/v1/integrations', [
            'provider' => 'mock',
            'name' => 'Mock QA',
        ])->assertCreated();

        $this->postJson('/api/v1/integrations/'.$conn->json('data.id').'/test')
            ->assertOk()
            ->assertJsonPath('data.status', 'connected');

        // Credentials never exposed
        $this->getJson('/api/v1/integrations/'.$conn->json('data.id'))
            ->assertOk()
            ->assertJsonMissingPath('data.credentials');

        $search = $this->postJson('/api/v1/court-cases/'.$this->case->id.'/external-search', [
            'integration_connection_id' => $conn->json('data.id'),
            'cnr_number' => 'MOCK01234567890123',
        ])->assertOk();

        $this->assertFalse($search->json('meta.requires_confirmation'));

        $ambiguous = $this->postJson('/api/v1/court-cases/'.$this->case->id.'/external-search', [
            'integration_connection_id' => $conn->json('data.id'),
            'force_ambiguous' => true,
            'case_number' => 'NOPE',
            'cnr_number' => '',
        ])->assertOk();
        $this->assertTrue($ambiguous->json('meta.requires_confirmation'));
        $this->assertGreaterThan(1, count($ambiguous->json('data')));

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/external-links', [
            'integration_connection_id' => $conn->json('data.id'),
            'external_id' => 'MOCK-CS-148-2026',
            'match_confidence' => 'low',
            'confirmed' => false,
        ])->assertStatus(422);

        $link = $this->postJson('/api/v1/court-cases/'.$this->case->id.'/external-links', [
            'integration_connection_id' => $conn->json('data.id'),
            'external_id' => 'MOCK-CS-148-2026',
            'cnr_number' => 'MOCK01234567890123',
            'match_confidence' => 'high',
            'is_test_data' => true,
            'confirmed' => true,
        ])->assertCreated();

        Hearing::withoutGlobalScopes()->create([
            'chamber_id' => $this->chamber->id,
            'matter_id' => $this->case->matter_id,
            'court_case_id' => $this->case->id,
            'title' => 'Existing',
            'status' => 'scheduled',
            'scheduled_at' => now(config('app.timezone'))->addDays(2)->setTime(10, 0),
            'assigned_advocate_id' => $this->owner->id,
            'courtroom' => '3',
        ]);

        $sync = $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync', [
            'court_case_external_link_id' => $link->json('data.id'),
        ])->assertOk();

        $this->assertFalse($sync->json('meta.applied'));
        $this->assertGreaterThan(0, count($sync->json('data.proposals')));

        $proposals = CourtSyncProposal::query()->where('court_case_id', $this->case->id)->where('status', 'pending')->get();
        $hearingProposal = $proposals->firstWhere('field_key', 'next_hearing_at');
        $stageProposal = $proposals->firstWhere('field_key', 'stage');

        $this->assertNotNull($hearingProposal);

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync-proposals/'.$hearingProposal->id.'/accept')
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        $this->assertDatabaseHas('hearings', [
            'court_case_id' => $this->case->id,
            'status' => 'scheduled',
        ]);

        if ($stageProposal) {
            $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync-proposals/'.$stageProposal->id.'/reject')
                ->assertOk()
                ->assertJsonPath('data.status', 'rejected');
        }

        // No-change second sync still succeeds
        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync', [
            'court_case_external_link_id' => $link->json('data.id'),
        ])->assertOk();

        // Unauthorized external cannot sync when not configured
        $ext = $this->postJson('/api/v1/integrations', [
            'provider' => 'authorized_external',
            'name' => 'External',
            'settings' => ['base_url' => 'https://evil.example'],
        ])->assertCreated();

        $this->postJson('/api/v1/integrations/'.$ext->json('data.id').'/test')
            ->assertOk()
            ->assertJsonPath('meta.connected', false);

        // Chamber isolation
        $other = Chamber::create(['name' => 'Other', 'slug' => 'o-'.uniqid(), 'is_active' => true]);
        $otherUser = User::factory()->create(['current_chamber_id' => $other->id, 'status' => 'active']);
        $otherUser->assignRole('chamber_owner');
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($otherUser, ['*']);

        $this->getJson('/api/v1/court-cases/'.$this->case->id.'/external-links')->assertNotFound();
        // Cross-chamber connection is hidden by tenant scope (404) rather than leaking existence.
        $this->getJson('/api/v1/integrations/'.$conn->json('data.id'))->assertNotFound();
    }

    public function test_unsafe_provider_url_rejected_and_unconfigured_external_blocked(): void
    {
        config(['court_providers.external_allowed_hosts' => ['api.partner.example']]);

        $ext = $this->postJson('/api/v1/integrations', [
            'provider' => 'authorized_external',
            'settings' => ['base_url' => 'http://127.0.0.1/admin'],
            'credentials' => ['api_token' => 'secret-token'],
        ])->assertCreated();

        $this->postJson('/api/v1/integrations/'.$ext->json('data.id').'/test')
            ->assertOk()
            ->assertJsonPath('meta.connected', false);

        $this->assertDatabaseMissing('integration_connections', [
            'id' => $ext->json('data.id'),
            'status' => 'connected',
        ]);

        // Secret not returned
        $show = $this->getJson('/api/v1/integrations/'.$ext->json('data.id'))->assertOk();
        $this->assertArrayNotHasKey('credentials', $show->json('data'));
        $this->assertTrue($show->json('data.credentials_configured'));
    }

    public function test_duplicate_order_proposal_prevented_on_accept(): void
    {
        $conn = IntegrationConnection::create([
            'chamber_id' => $this->chamber->id,
            'provider' => 'mock',
            'provider_type' => 'mock',
            'name' => 'Mock',
            'status' => 'connected',
        ]);

        $link = $this->postJson('/api/v1/court-cases/'.$this->case->id.'/external-links', [
            'integration_connection_id' => $conn->id,
            'external_id' => 'MOCK-CS-148-2026',
            'match_confidence' => 'high',
            'confirmed' => true,
            'is_test_data' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync', [
            'court_case_external_link_id' => $link->json('data.id'),
        ])->assertOk();

        $orderProposal = CourtSyncProposal::query()
            ->where('court_case_id', $this->case->id)
            ->where('category', 'order')
            ->first();

        $this->assertNotNull($orderProposal);

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync-proposals/'.$orderProposal->id.'/accept')
            ->assertOk();

        $this->assertDatabaseCount('court_orders', 1);

        // Second accept path via new proposal with same external id is skipped by duplicate check
        $dup = CourtSyncProposal::create([
            'chamber_id' => $this->chamber->id,
            'court_case_id' => $this->case->id,
            'integration_connection_id' => $conn->id,
            'field_key' => $orderProposal->field_key,
            'category' => 'order',
            'proposed_value' => 'dup',
            'proposed_payload' => $orderProposal->proposed_payload,
            'status' => 'pending',
        ]);

        $this->postJson('/api/v1/court-cases/'.$this->case->id.'/sync-proposals/'.$dup->id.'/accept')
            ->assertOk();

        $this->assertDatabaseCount('court_orders', 1);
    }
}
