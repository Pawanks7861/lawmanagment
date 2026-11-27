<?php

namespace Tests\Feature\Api;

use App\Models\AiResearchSource;
use App\Models\AiSetting;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\CourtOrder;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use App\Support\DocumentScanStatus;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AiLegalAssistantPhase6cTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('private');
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter}
     */
    protected function boot(string $role = 'chamber_owner'): array
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $chamber = Chamber::create(['name' => 'AI Chamber', 'slug' => 'ai-'.uniqid(), 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-AI-1', 'name' => 'AI Client']);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id, 'name' => 'Civil', 'slug' => 'civil-ai', 'is_active' => true,
        ]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-AI-1',
            'title' => 'AI matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'assigned_advocate_id' => $user->id,
            'status' => 'open',
        ]);

        Sanctum::actingAs($user, ['*']);

        return compact('user', 'chamber', 'matter');
    }

    public function test_disabled_ai_blocks_generation_but_settings_readable(): void
    {
        $this->boot();
        $this->getJson('/api/v1/ai/settings')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.provider', 'disabled')
            ->assertJsonMissingPath('data.credentials');

        $this->postJson('/api/v1/ai/conversations', ['title' => 'Test'])->assertCreated();
        $id = AiSetting::query()->first()?->chamber_id;
        $conv = $this->postJson('/api/v1/ai/conversations', ['title' => 'Ask'])->json('data.id');
        $this->postJson('/api/v1/ai/conversations/'.$conv.'/ask', ['message' => 'Summarize'])
            ->assertStatus(422);
        $this->assertNotNull($id);
    }

    public function test_mock_provider_court_order_summary_and_sources(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', [
            'enabled' => true,
            'provider' => 'mock',
            'data_processing_acknowledged' => true,
        ])->assertOk()->assertJsonPath('data.provider', 'mock');

        $this->postJson('/api/v1/ai/settings/test')
            ->assertOk()
            ->assertJsonPath('data.connected', true);

        $order = CourtOrder::create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'order_number' => 'O-1',
            'order_date' => now()->toDateString(),
            'summary' => "The Court directs the parties to file written submissions within two weeks.\nNext listing is for arguments.",
        ]);

        $res = $this->postJson('/api/v1/ai/court-orders/'.$order->id.'/summarize')
            ->assertOk()
            ->assertJsonPath('meta.requires_review', true);

        $this->assertStringContainsString('MOCK', $res->json('data.output_text'));
        $this->assertNotEmpty($res->json('data.sources'));
        $this->assertEquals('completed', $res->json('data.status'));
    }

    public function test_quarantined_document_blocked_from_analysis(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', ['enabled' => true, 'provider' => 'mock'])->assertOk();

        $path = 'chambers/'.$ctx['chamber']->id.'/documents/infected.txt';
        Storage::disk('private')->put($path, 'secret text');
        $doc = Document::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Infected',
            'file_path' => $path,
            'mime_type' => 'text/plain',
            'original_filename' => 'infected.txt',
            'scan_status' => DocumentScanStatus::INFECTED,
            'uploaded_by' => $ctx['user']->id,
        ]);

        $this->postJson('/api/v1/ai/documents/'.$doc->id.'/analyze')
            ->assertStatus(422);
    }

    public function test_document_analysis_and_conversation_with_txt(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', ['enabled' => true, 'provider' => 'mock'])->assertOk();

        $path = 'chambers/'.$ctx['chamber']->id.'/documents/notice.txt';
        Storage::disk('private')->put($path, "Legal Notice\nSender: A\nRecipient: B\nDemand payment of Rs 1 lakh within 15 days.");
        $doc = Document::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Notice',
            'file_path' => $path,
            'mime_type' => 'text/plain',
            'original_filename' => 'notice.txt',
            'scan_status' => DocumentScanStatus::CLEAN,
            'uploaded_by' => $ctx['user']->id,
        ]);

        $this->postJson('/api/v1/ai/documents/'.$doc->id.'/analyze', ['analysis_type' => 'summary'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $conv = $this->postJson('/api/v1/ai/conversations', [
            'title' => 'Matter chat',
            'matter_id' => $ctx['matter']->id,
        ])->assertCreated()->json('data.id');

        $ask = $this->postJson('/api/v1/ai/conversations/'.$conv.'/ask', [
            'message' => 'Summarize this matter notice',
            'document_ids' => [$doc->id],
        ])->assertOk();

        $this->assertGreaterThanOrEqual(2, count($ask->json('data.messages')));
    }

    public function test_research_requires_sources_and_rejects_empty_registry(): void
    {
        $this->boot();
        $this->patchJson('/api/v1/ai/settings', ['enabled' => true, 'provider' => 'mock'])->assertOk();
        $this->postJson('/api/v1/ai/research', ['question' => 'What is Section 73 Contract Act?'])
            ->assertStatus(422);

        $this->postJson('/api/v1/ai/research/sources', [
            'source_type' => 'statute',
            'title' => 'Indian Contract Act, 1872 — Section 73 (fixture)',
            'citation' => 'ICA 1872 s.73',
            'statute_code' => 'ICA-1872',
            'version_label' => 'historical fixture',
            'jurisdiction' => 'India',
            'body_text' => 'Compensation for loss or damage caused by breach of contract. Fixture text for tests only.',
        ])->assertCreated();

        $this->postJson('/api/v1/ai/research', ['question' => 'Compensation for breach of contract'])
            ->assertOk()
            ->assertJsonPath('meta.comprehensive_database', false)
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_hearing_brief_and_confirmed_task(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', ['enabled' => true, 'provider' => 'mock'])->assertOk();

        $hearing = Hearing::create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Arguments',
            'scheduled_at' => now()->addDays(2),
            'status' => 'scheduled',
            'assigned_advocate_id' => $ctx['user']->id,
            'preparation_status' => 'not_started',
        ]);

        $this->postJson('/api/v1/ai/hearings/'.$hearing->id.'/brief')
            ->assertOk()
            ->assertJsonPath('meta.draft', true);

        $this->postJson('/api/v1/ai/hearings/'.$hearing->id.'/confirm-task', [
            'title' => 'File written submissions',
            'source_extract' => 'Court directed filings',
            'confirm' => true,
        ])->assertCreated()
            ->assertJsonPath('meta.deadline_verified', false);
    }

    public function test_chamber_isolation_and_client_blocked(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', ['enabled' => true, 'provider' => 'mock'])->assertOk();
        $convId = $this->postJson('/api/v1/ai/conversations', ['title' => 'Private'])->json('data.id');

        $outsider = User::factory()->create();
        $outsider->assignRole('chamber_owner');
        $other = Chamber::create(['name' => 'Other AI', 'slug' => 'oai-'.uniqid(), 'is_active' => true]);
        $outsider->update(['current_chamber_id' => $other->id]);
        ChamberMember::create(['chamber_id' => $other->id, 'user_id' => $outsider->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($outsider, ['*']);

        $this->getJson('/api/v1/ai/conversations/'.$convId)->assertNotFound();

        $client = User::factory()->create(['current_chamber_id' => $ctx['chamber']->id]);
        $client->assignRole('client');
        ChamberMember::create(['chamber_id' => $ctx['chamber']->id, 'user_id' => $client->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $ctx['chamber']->id);
        Sanctum::actingAs($client, ['*']);
        $this->postJson('/api/v1/ai/conversations', ['title' => 'Nope'])->assertForbidden();
    }

    public function test_usage_quota_enforced(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', [
            'enabled' => true,
            'provider' => 'mock',
            'monthly_request_limit' => 1,
        ])->assertOk();

        AiResearchSource::create([
            'chamber_id' => $ctx['chamber']->id,
            'source_type' => 'statute',
            'title' => 'Fixture CPA',
            'body_text' => 'Consumer protection fixture text.',
            'is_active' => true,
            'created_by' => $ctx['user']->id,
        ]);

        $this->postJson('/api/v1/ai/research', ['question' => 'consumer'])->assertOk();
        $this->postJson('/api/v1/ai/research', ['question' => 'consumer again'])->assertStatus(422);
    }

    public function test_credentials_never_returned_and_idempotent_summary(): void
    {
        $ctx = $this->boot();
        $this->patchJson('/api/v1/ai/settings', [
            'enabled' => true,
            'provider' => 'openai_compatible',
            'api_key' => 'sk-test-secret-value',
            'model' => 'gpt-4o-mini',
            'data_processing_acknowledged' => true,
        ])->assertOk()
            ->assertJsonPath('data.has_api_key', true)
            ->assertJsonMissing(['api_key' => 'sk-test-secret-value']);

        $order = CourtOrder::create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'summary' => 'Directions to appear.',
            'order_date' => now()->toDateString(),
        ]);

        // Without live network credentials working, openai may fail — switch to mock for idempotency proof.
        $this->patchJson('/api/v1/ai/settings', ['provider' => 'mock'])->assertOk();
        $a = $this->postJson('/api/v1/ai/court-orders/'.$order->id.'/summarize', [
            'idempotency_key' => 'sum-1',
        ])->assertOk()->json('data.id');
        $b = $this->postJson('/api/v1/ai/court-orders/'.$order->id.'/summarize', [
            'idempotency_key' => 'sum-1',
        ])->assertOk()->json('data.id');
        $this->assertEquals($a, $b);
    }
}
