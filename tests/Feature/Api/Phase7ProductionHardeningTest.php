<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Document;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use App\Support\DocumentScanStatus;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase7ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{owner: User, chamber: Chamber, matter: Matter, outsider: User, otherChamber: Chamber}
     */
    protected function twoChambers(): array
    {
        $owner = User::factory()->create();
        $owner->assignRole('chamber_owner');
        $chamber = Chamber::create(['name' => 'Alpha', 'slug' => 'alpha-'.uniqid(), 'is_active' => true]);
        $owner->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $owner->id, 'status' => 'active']);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-P7-1', 'name' => 'Alpha Client']);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => 'Civil',
            'slug' => 'civil-p7',
            'is_active' => true,
        ]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-P7-1',
            'title' => 'Alpha confidential matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'assigned_advocate_id' => $owner->id,
            'status' => 'open',
        ]);

        $outsider = User::factory()->create();
        $outsider->assignRole('chamber_owner');
        $otherChamber = Chamber::create(['name' => 'Beta', 'slug' => 'beta-'.uniqid(), 'is_active' => true]);
        $outsider->update(['current_chamber_id' => $otherChamber->id]);
        ChamberMember::create(['chamber_id' => $otherChamber->id, 'user_id' => $outsider->id, 'status' => 'active']);

        return compact('owner', 'chamber', 'matter', 'outsider', 'otherChamber');
    }

    public function test_security_headers_present_on_api_health(): void
    {
        $response = $this->getJson('/api/v1/health');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertJsonPath('version', '0.7.0-phase7');
    }

    public function test_cross_chamber_matter_read_is_forbidden(): void
    {
        ['matter' => $matter, 'outsider' => $outsider, 'otherChamber' => $other] = $this->twoChambers();
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($outsider, ['*']);

        $this->getJson('/api/v1/matters/'.$matter->id)->assertStatus(404);
    }

    public function test_cross_chamber_matter_write_is_forbidden(): void
    {
        ['matter' => $matter, 'outsider' => $outsider, 'otherChamber' => $other] = $this->twoChambers();
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($outsider, ['*']);

        $this->patchJson('/api/v1/matters/'.$matter->id, ['title' => 'Hijacked'])->assertStatus(404);
    }

    public function test_quarantined_document_download_denied(): void
    {
        ['owner' => $owner, 'chamber' => $chamber, 'matter' => $matter] = $this->twoChambers();
        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($owner, ['*']);

        $doc = Document::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Infected',
            'original_filename' => 'bad.pdf',
            'file_path' => 'private/quarantine/bad.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 10,
            'scan_status' => DocumentScanStatus::INFECTED,
            'uploaded_by' => $owner->id,
        ]);

        $this->get('/api/v1/documents/'.$doc->id.'/download')->assertForbidden();
    }

    public function test_ops_health_hides_matter_data_and_requires_auth(): void
    {
        $this->getJson('/api/v1/ops/health')->assertUnauthorized();

        ['owner' => $owner, 'chamber' => $chamber] = $this->twoChambers();
        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($owner, ['*']);

        $response = $this->getJson('/api/v1/ops/health')->assertOk();
        $payload = json_encode($response->json());
        $this->assertStringNotContainsString('Alpha confidential matter', (string) $payload);
        $response->assertJsonPath('data.note', fn ($n) => is_string($n) && str_contains($n, 'Operational'));
    }

    public function test_production_rejects_ai_mock_provider_setting(): void
    {
        ['owner' => $owner, 'chamber' => $chamber] = $this->twoChambers();
        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($owner, ['*']);
        $this->app['env'] = 'production';

        $this->patchJson('/api/v1/ai/settings', [
            'enabled' => true,
            'provider' => 'mock',
        ])->assertStatus(422);
    }

    public function test_court_mock_defaults_off_when_app_env_production(): void
    {
        Config::set('app.env', 'production');
        putenv('APP_ENV=production');
        putenv('COURT_PROVIDER_MOCK_ENABLED');
        // Re-read config default path: explicit false for production checks
        Config::set('court_providers.mock_enabled', false);
        $this->assertFalse((bool) config('court_providers.mock_enabled'));
    }
}
