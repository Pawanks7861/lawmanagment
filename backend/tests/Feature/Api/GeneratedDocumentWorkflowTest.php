<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtCase;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GeneratedDocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{chamber: Chamber, advocate: User, matter: Matter, client: Client, template: DocumentTemplate}
     */
    private function seedContext(bool $withCases = false): array
    {
        $chamber = Chamber::create([
            'name' => 'Gen Docs Chamber',
            'slug' => 'gen-docs-'.uniqid(),
            'is_active' => true,
        ]);

        $advocate = User::factory()->create([
            'name' => 'Adv. Generator',
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $advocate->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $advocate->id,
            'is_owner' => true,
            'status' => 'active',
        ]);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-GEN-1',
            'client_type' => 'individual',
            'name' => 'Placeholder Client',
            'onboarding_status' => 'active',
        ]);

        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-GEN-001',
            'title' => 'Notice matter',
            'client_id' => $client->id,
            'assigned_advocate_id' => $advocate->id,
            'status' => 'open',
        ]);

        if ($withCases) {
            $court = Court::withoutGlobalScopes()->create([
                'chamber_id' => $chamber->id,
                'name' => 'District Court Demo',
                'court_type' => 'district',
            ]);
            CourtCase::withoutGlobalScopes()->create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'court_id' => $court->id,
                'case_number' => 'CS-101/2026',
                'status' => 'pending',
            ]);
            CourtCase::withoutGlobalScopes()->create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'court_id' => $court->id,
                'case_number' => 'CS-202/2026',
                'status' => 'pending',
            ]);
        }

        $template = DocumentTemplate::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'name' => 'Legal Notice',
            'template_type' => 'notice',
            'body' => "LEGAL NOTICE\n\nClient {{client_name}}\nMatter {{matter_number}}\nCase {{case_number}}\nCourt {{court_name}}\nAdvocate {{advocate_name}}\nDate {{document_date}}",
            'variables' => ['client_name', 'matter_number', 'case_number', 'court_name', 'advocate_name', 'document_date'],
            'is_active' => true,
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($advocate, ['*']);

        return compact('chamber', 'advocate', 'matter', 'client', 'template');
    }

    public function test_preview_populates_placeholders_from_matter(): void
    {
        $ctx = $this->seedContext();

        $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/preview', [
            'matter_id' => $ctx['matter']->id,
        ])->assertOk()
            ->assertJsonPath('data.context.client_name', 'Placeholder Client')
            ->assertJsonPath('data.context.matter_number', 'MAT-GEN-001')
            ->assertJsonPath('data.context.advocate_name', 'Adv. Generator');
    }

    public function test_multiple_court_cases_do_not_auto_select(): void
    {
        $ctx = $this->seedContext(withCases: true);

        $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/preview', [
            'matter_id' => $ctx['matter']->id,
        ])->assertOk()
            ->assertJsonPath('data.context.case_number', '')
            ->assertJsonPath('data.selected_court_case_id', null)
            ->assertJsonCount(2, 'data.court_cases');
    }

    public function test_generate_persists_draft_and_supports_edit_reload(): void
    {
        $ctx = $this->seedContext();

        $create = $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/generate', [
            'matter_id' => $ctx['matter']->id,
            'overrides' => [
                'opposing_party' => 'Acme Respondent',
            ],
            'idempotency_key' => 'req-abc-1',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.title', 'Legal Notice');

        $id = $create->json('data.id');
        $this->assertDatabaseHas('generated_documents', [
            'id' => $id,
            'matter_id' => $ctx['matter']->id,
            'status' => 'draft',
        ]);

        $this->assertStringContainsString('Placeholder Client', (string) $create->json('data.body'));

        $this->patchJson('/api/v1/generated-documents/'.$id, [
            'title' => 'Legal Notice — revised',
            'body' => "Revised body for {{client}} should remain literal text.\nSecond paragraph.",
        ])->assertOk()
            ->assertJsonPath('data.title', 'Legal Notice — revised');

        $this->getJson('/api/v1/generated-documents/'.$id)
            ->assertOk()
            ->assertJsonPath('data.body', "Revised body for {{client}} should remain literal text.\nSecond paragraph.");

        $this->getJson('/api/v1/generated-documents?matter_id='.$ctx['matter']->id)
            ->assertOk()
            ->assertJsonPath('data.0.id', $id);
    }

    public function test_idempotent_generate_does_not_duplicate(): void
    {
        $ctx = $this->seedContext();

        $payload = [
            'matter_id' => $ctx['matter']->id,
            'idempotency_key' => 'same-key-42',
        ];

        $first = $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/generate', $payload)
            ->assertCreated()
            ->json('data.id');

        $second = $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/generate', $payload)
            ->assertCreated()
            ->json('data.id');

        $this->assertSame($first, $second);
        $this->assertSame(1, GeneratedDocument::query()->count());
    }

    public function test_rejects_empty_template_body(): void
    {
        $ctx = $this->seedContext();
        $ctx['template']->update(['body' => '   ']);

        $this->postJson('/api/v1/document-templates/'.$ctx['template']->id.'/generate', [
            'matter_id' => $ctx['matter']->id,
        ])->assertStatus(422);
    }

    public function test_rejects_editing_non_draft(): void
    {
        $ctx = $this->seedContext();

        $doc = GeneratedDocument::create([
            'chamber_id' => $ctx['chamber']->id,
            'document_template_id' => $ctx['template']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Locked notice',
            'status' => 'pending_review',
            'body' => 'Original',
            'generated_by' => $ctx['advocate']->id,
        ]);

        $this->patchJson('/api/v1/generated-documents/'.$doc->id, [
            'body' => 'Tampered',
        ])->assertStatus(422);
    }

    public function test_chamber_isolation_for_generated_documents(): void
    {
        $ctx = $this->seedContext();
        $other = Chamber::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'is_active' => true]);
        $intruder = User::factory()->create(['current_chamber_id' => $other->id, 'status' => 'active']);
        $intruder->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $other->id,
            'user_id' => $intruder->id,
            'is_owner' => true,
            'status' => 'active',
        ]);

        $doc = GeneratedDocument::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'document_template_id' => $ctx['template']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Secret draft',
            'status' => 'draft',
            'body' => 'Confidential',
            'generated_by' => $ctx['advocate']->id,
        ]);

        Sanctum::actingAs($intruder, ['*']);
        app()->instance('current_chamber_id', $other->id);

        $this->getJson('/api/v1/generated-documents/'.$doc->id)->assertNotFound();
    }

    public function test_pdf_export_for_generated_document(): void
    {
        $ctx = $this->seedContext();

        $doc = GeneratedDocument::create([
            'chamber_id' => $ctx['chamber']->id,
            'document_template_id' => $ctx['template']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Exportable Notice',
            'status' => 'draft',
            'body' => "LEGAL NOTICE\nClient Placeholder Client",
            'generated_by' => $ctx['advocate']->id,
        ]);

        $this->get('/api/v1/exports/pdf/generated-document?generated_document_id='.$doc->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
