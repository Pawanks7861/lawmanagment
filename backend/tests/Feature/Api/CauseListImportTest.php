<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\CourtCase;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CauseListImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_preview_and_commit_are_idempotent(): void
    {
        $chamber = Chamber::create(['name' => 'CL', 'slug' => 'cl-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id, 'status' => 'active']);
        $user->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'is_owner' => true,
            'status' => 'active',
        ]);

        CourtCase::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'case_number' => 'CS-55/2026',
            'cnr_number' => 'CNR123',
            'status' => 'active',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $csv = "case_number,cnr_number,item_number,remarks\nCS-55/2026,CNR123,1,Arguments\nCS-99/2026,,2,Unmatched\n";
        $file = UploadedFile::fake()->createWithContent('board.csv', $csv);

        $preview = $this->post('/api/v1/cause-lists/import', [
            'file' => $file,
            'list_date' => '2026-11-27',
        ], ['Accept' => 'application/json']);

        $preview->assertOk()
            ->assertJsonPath('meta.committed', false)
            ->assertJsonPath('meta.matched', 1);

        $importKey = $preview->json('data.import_key');
        $entries = collect($preview->json('data.preview'))->pluck('mapped')->all();

        $first = $this->postJson('/api/v1/cause-lists/import-commit', [
            'import_key' => $importKey,
            'source_name' => 'board.csv',
            'list_date' => '2026-11-27',
            'entries' => $entries,
        ])->assertCreated();

        $listId = $first->json('data.id');

        $second = $this->postJson('/api/v1/cause-lists/import-commit', [
            'import_key' => $importKey,
            'source_name' => 'board.csv',
            'list_date' => '2026-11-27',
            'entries' => $entries,
        ])->assertOk();

        $this->assertSame($listId, $second->json('data.id'));
        $this->assertDatabaseCount('cause_lists', 1);
    }
}
