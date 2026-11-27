<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\DocumentTemplate;
use App\Models\Matter;
use App\Models\PortalMatterAccess;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentsPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('private');
    }

    protected function seedChamberWithDocument(): array
    {
        $chamber = Chamber::create(['name' => 'Docs Chamber', 'slug' => 'docs-chamber', 'is_active' => true]);
        $advocate = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $advocate->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $advocate->id,
            'status' => 'active',
        ]);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-DOC-001',
            'client_type' => 'individual',
            'name' => 'Test Client',
        ]);

        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-DOC-001',
            'title' => 'Document matter',
            'client_id' => $client->id,
            'status' => 'open',
        ]);

        $path = "chambers/{$chamber->id}/documents/test.pdf";
        Storage::disk('private')->put($path, 'pdf-bytes');

        $document = Document::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Secured doc',
            'category' => 'petitions',
            'file_path' => $path,
            'original_filename' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 8,
            'scan_status' => 'clean',
            'uploaded_by' => $advocate->id,
        ]);

        app()->instance('current_chamber_id', $chamber->id);

        return compact('chamber', 'advocate', 'matter', 'document', 'client');
    }

    public function test_advocate_can_download_authorized_document(): void
    {
        $ctx = $this->seedChamberWithDocument();
        Sanctum::actingAs($ctx['advocate'], ['*']);

        $this->get('/api/v1/documents/'.$ctx['document']->id.'/download')
            ->assertOk();
    }

    public function test_unauthorized_user_cannot_download_document(): void
    {
        $ctx = $this->seedChamberWithDocument();

        $intruder = User::factory()->create(['current_chamber_id' => $ctx['chamber']->id]);
        $intruder->assignRole('junior_advocate');
        ChamberMember::create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $intruder->id,
            'status' => 'active',
        ]);

        Sanctum::actingAs($intruder, ['*']);

        $this->get('/api/v1/documents/'.$ctx['document']->id.'/download')
            ->assertForbidden();
    }

    public function test_client_cannot_access_unshared_matter_via_portal(): void
    {
        $ctx = $this->seedChamberWithDocument();

        $otherMatter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_number' => 'MAT-DOC-002',
            'title' => 'Other matter',
            'client_id' => $ctx['client']->id,
            'status' => 'open',
        ]);

        $clientUser = User::factory()->create(['current_chamber_id' => $ctx['chamber']->id]);
        $clientUser->assignRole('client');
        ChamberMember::create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $clientUser->id,
            'status' => 'active',
        ]);

        PortalMatterAccess::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $clientUser->id,
            'matter_id' => $ctx['matter']->id,
        ]);

        Sanctum::actingAs($clientUser, ['*']);

        $this->getJson('/api/v1/portal/matters/'.$otherMatter->id)->assertNotFound();
    }

    public function test_client_cannot_download_document_without_share(): void
    {
        $ctx = $this->seedChamberWithDocument();

        $clientUser = User::factory()->create(['current_chamber_id' => $ctx['chamber']->id]);
        $clientUser->assignRole('client');
        ChamberMember::create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $clientUser->id,
            'status' => 'active',
        ]);

        PortalMatterAccess::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $clientUser->id,
            'matter_id' => $ctx['matter']->id,
        ]);

        Sanctum::actingAs($clientUser, ['*']);

        $this->get('/api/v1/portal/documents/'.$ctx['document']->id.'/download')
            ->assertForbidden();
    }

    public function test_template_generation_creates_draft(): void
    {
        $ctx = $this->seedChamberWithDocument();
        Sanctum::actingAs($ctx['advocate'], ['*']);

        $template = DocumentTemplate::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'name' => 'Notice',
            'body' => 'Client {{client_name}} matter {{matter_number}}',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/document-templates/'.$template->id.'/generate', [
            'matter_id' => $ctx['matter']->id,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonStructure(['data' => ['body', 'template_disclaimer']]);
    }

    public function test_document_upload_requires_valid_type(): void
    {
        $ctx = $this->seedChamberWithDocument();
        Sanctum::actingAs($ctx['advocate'], ['*']);

        $file = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');

        $this->post('/api/v1/documents', [
            'title' => 'Bad file',
            'category' => 'petitions',
            'matter_id' => $ctx['matter']->id,
            'file' => $file,
        ])->assertStatus(422);
    }
}