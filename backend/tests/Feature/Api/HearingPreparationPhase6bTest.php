<?php

namespace Tests\Feature\Api;

use App\Jobs\SendUpcomingHearingReminders;
use App\Models\AuditLog;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\ClientUpdate;
use App\Models\Document;
use App\Models\FeeEntry;
use App\Models\Hearing;
use App\Models\HearingPreparationItem;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\MatterEvent;
use App\Models\Task;
use App\Models\User;
use App\Notifications\HearingPreparationNotReadyReminder;
use App\Support\DocumentScanStatus;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HearingPreparationPhase6bTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter, hearing: Hearing}
     */
    protected function bootContext(string $role = 'chamber_owner'): array
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $chamber = Chamber::create([
            'name' => 'Prep Chamber',
            'slug' => 'prep-chamber-'.uniqid(),
            'is_active' => true,
        ]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-PREP-001',
            'name' => 'Prep Client',
        ]);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => 'Civil',
            'slug' => 'civil-prep',
            'is_active' => true,
        ]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-PREP-001',
            'title' => 'Preparation matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'assigned_advocate_id' => $user->id,
            'status' => 'open',
        ]);

        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/hearings', [
            'matter_id' => $matter->id,
            'title' => 'Arguments',
            'hearing_date' => now()->addDay()->toDateString(),
            'hearing_type' => 'regular',
            'assigned_advocate_id' => $user->id,
        ])->assertCreated();

        $hearing = Hearing::findOrFail($create->json('data.id'));

        return compact('user', 'chamber', 'matter', 'hearing');
    }

    public function test_instantiate_checklist_from_default_template(): void
    {
        $ctx = $this->bootContext();

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')
            ->assertCreated()
            ->assertJsonPath('data.hearing.preparation_status', 'in_progress');

        $this->assertGreaterThanOrEqual(8, HearingPreparationItem::where('hearing_id', $ctx['hearing']->id)->count());
        $this->assertTrue(
            AuditLog::query()->where('event', 'hearing.preparation.checklist_created')->exists()
        );

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')
            ->assertStatus(422);
    }

    public function test_assign_complete_and_confirm_ready_workflow(): void
    {
        $ctx = $this->bootContext();
        $junior = User::factory()->create(['current_chamber_id' => $ctx['chamber']->id]);
        $junior->assignRole('junior_advocate');
        ChamberMember::create([
            'chamber_id' => $ctx['chamber']->id,
            'user_id' => $junior->id,
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')->assertCreated();

        $items = HearingPreparationItem::where('hearing_id', $ctx['hearing']->id)->get();
        $first = $items->first();

        $this->patchJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/items/'.$first->id, [
            'assigned_to' => $junior->id,
            'due_date' => now()->addDay()->toDateString(),
        ])->assertOk()->assertJsonPath('data.assigned_to', $junior->id);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/confirm-ready')
            ->assertStatus(422);

        foreach ($items as $item) {
            $this->patchJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/items/'.$item->id, [
                'status' => 'completed',
            ])->assertOk();
        }

        $this->assertNotNull($items->first()->fresh()->completed_at);
        $this->assertEquals($ctx['user']->id, $items->first()->fresh()->completed_by);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/confirm-ready', [
            'reason' => 'All required items done',
        ])->assertOk()->assertJsonPath('data.preparation_status', 'ready');

        $this->assertNotNull($ctx['hearing']->fresh()->preparation_confirmed_at);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/reopen', [
            'reason' => 'New order arrived',
        ])->assertOk()->assertJsonPath('data.preparation_status', 'in_progress');

        $this->assertNull($ctx['hearing']->fresh()->preparation_confirmed_at);
        $this->assertEquals('completed', $items->first()->fresh()->status);
    }

    public function test_unauthorized_user_cannot_mutate_checklist(): void
    {
        $ctx = $this->bootContext();
        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')->assertCreated();
        $item = HearingPreparationItem::where('hearing_id', $ctx['hearing']->id)->firstOrFail();

        $outsider = User::factory()->create();
        $outsider->assignRole('advocate');
        $other = Chamber::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'is_active' => true]);
        $outsider->update(['current_chamber_id' => $other->id]);
        ChamberMember::create(['chamber_id' => $other->id, 'user_id' => $outsider->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($outsider, ['*']);

        $this->patchJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/items/'.$item->id, [
            'status' => 'completed',
        ])->assertNotFound();
    }

    public function test_link_document_blocks_infected_and_is_idempotent(): void
    {
        $ctx = $this->bootContext();

        $clean = Document::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Clean petition',
            'category' => 'petitions',
            'file_path' => 'chambers/'.$ctx['chamber']->id.'/documents/clean.pdf',
            'scan_status' => DocumentScanStatus::CLEAN,
            'uploaded_by' => $ctx['user']->id,
        ]);
        $infected = Document::withoutGlobalScopes()->create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'title' => 'Infected file',
            'category' => 'other',
            'file_path' => 'chambers/'.$ctx['chamber']->id.'/documents/infected.pdf',
            'scan_status' => DocumentScanStatus::INFECTED,
            'uploaded_by' => $ctx['user']->id,
        ]);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/documents', [
            'document_id' => $infected->id,
        ])->assertStatus(422);

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/documents', [
            'document_id' => $clean->id,
            'label' => 'petition',
        ])->assertCreated();

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/documents', [
            'document_id' => $clean->id,
        ])->assertCreated();

        $this->assertEquals(1, $ctx['hearing']->preparationDocuments()->count());
    }

    public function test_create_linked_task_appears_in_tasks_module(): void
    {
        $ctx = $this->bootContext();

        $response = $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/items', [
            'title' => 'Draft written submissions',
            'is_required' => true,
            'create_task' => true,
            'due_date' => now()->addDays(2)->toDateString(),
        ])->assertCreated();

        $taskId = $response->json('data.task_id');
        $this->assertNotNull($taskId);

        $task = Task::findOrFail($taskId);
        $this->assertEquals($ctx['hearing']->id, $task->hearing_id);
        $this->assertEquals($ctx['matter']->id, $task->matter_id);

        $this->getJson('/api/v1/tasks?hearing_id='.$ctx['hearing']->id)
            ->assertOk()
            ->assertJsonFragment(['id' => $taskId]);
    }

    public function test_complete_hearing_follow_ups_fee_next_hearing_and_client_draft(): void
    {
        $ctx = $this->bootContext();
        Cache::put(
            sprintf(
                'hearing-reminder:prep-not-ready:%d:%s:%s',
                $ctx['hearing']->id,
                $ctx['user']->id,
                $ctx['hearing']->scheduled_at->timestamp
            ),
            1,
            now()->addDay()
        );

        $complete = $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/complete', [
            'outcome' => 'Adjourned',
            'outcome_summary' => 'Matter listed for arguments',
            'next_hearing_date' => now()->addWeeks(2)->toDateString(),
            'confirm_next_hearing_date' => true,
            'follow_up_tasks' => [
                ['title' => 'File written submissions'],
            ],
            'fee' => [
                'amount' => 5000,
                'description' => 'Appearance fee',
            ],
        ])->assertOk();

        $this->assertEquals('completed', $complete->json('data.hearing.status'));
        $this->assertNotNull($complete->json('data.next_hearing.id'));
        $this->assertCount(1, $complete->json('data.follow_up_tasks'));

        $this->assertTrue(
            MatterEvent::query()
                ->where('matter_id', $ctx['matter']->id)
                ->where('event_type', 'hearing_completed')
                ->exists()
        );

        $this->assertTrue(
            FeeEntry::query()
                ->where('hearing_id', $ctx['hearing']->id)
                ->where('amount', 5000)
                ->exists()
        );

        $nextId = $complete->json('data.next_hearing.id');
        $this->assertNotEquals($ctx['hearing']->id, $nextId);
        $nextStatus = Hearing::findOrFail($nextId)->status;
        $this->assertEquals('scheduled', $nextStatus instanceof \BackedEnum ? $nextStatus->value : $nextStatus);
        $completedStatus = $ctx['hearing']->fresh()->status;
        $this->assertEquals('completed', $completedStatus instanceof \BackedEnum ? $completedStatus->value : $completedStatus);

        $this->assertFalse(Cache::has(
            sprintf(
                'hearing-reminder:prep-not-ready:%d:%s:%s',
                $ctx['hearing']->id,
                $ctx['user']->id,
                $ctx['hearing']->scheduled_at->timestamp
            )
        ));

        $draft = $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/client-update-draft')
            ->assertCreated();
        $this->assertFalse($draft->json('meta.published'));
        $this->assertEquals('draft', $draft->json('data.status'));
        $this->assertFalse((bool) $draft->json('data.visible_to_client'));

        $update = ClientUpdate::findOrFail($draft->json('data.id'));
        $this->assertEquals('draft', $update->status instanceof \BackedEnum ? $update->status->value : $update->status);
        $this->assertFalse($update->visible_to_client);
    }

    public function test_complete_requires_confirm_for_next_date(): void
    {
        $ctx = $this->bootContext();

        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/complete', [
            'outcome' => 'Adjourned',
            'next_hearing_date' => now()->addMonth()->toDateString(),
        ])->assertStatus(422);
    }

    public function test_my_legal_day_returns_authorized_aggregate(): void
    {
        $ctx = $this->bootContext();

        $this->getJson('/api/v1/my-legal-day?range=today')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'greeting',
                    'cards',
                    'todays_schedule',
                    'tomorrow_preparation',
                    'pending_tasks',
                    'court_updates',
                ],
            ]);
    }

    public function test_chamber_isolation_on_preparation_workspace(): void
    {
        $ctx = $this->bootContext();
        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')->assertCreated();

        $outsider = User::factory()->create();
        $outsider->assignRole('chamber_owner');
        $other = Chamber::create(['name' => 'Iso', 'slug' => 'iso-'.uniqid(), 'is_active' => true]);
        $outsider->update(['current_chamber_id' => $other->id]);
        ChamberMember::create(['chamber_id' => $other->id, 'user_id' => $outsider->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $other->id);
        Sanctum::actingAs($outsider, ['*']);

        $this->getJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation')->assertNotFound();
        $this->getJson('/api/v1/reports/hearing-preparation-daily')->assertOk();
    }

    public function test_prep_not_ready_reminder_uses_existing_scheduler(): void
    {
        Notification::fake();
        $ctx = $this->bootContext();
        $ctx['hearing']->update([
            'scheduled_at' => now(config('app.timezone'))->addDay()->setTime(11, 0),
            'preparation_status' => 'in_progress',
        ]);

        (new SendUpcomingHearingReminders('day_before'))->handle();

        Notification::assertSentTo($ctx['user'], HearingPreparationNotReadyReminder::class);
    }

    public function test_reschedule_preserves_preparation_items(): void
    {
        $ctx = $this->bootContext();
        $this->postJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/instantiate')->assertCreated();
        $item = HearingPreparationItem::where('hearing_id', $ctx['hearing']->id)->firstOrFail();
        $this->patchJson('/api/v1/hearings/'.$ctx['hearing']->id.'/preparation/items/'.$item->id, [
            'status' => 'completed',
        ])->assertOk();

        $this->patchJson('/api/v1/hearings/'.$ctx['hearing']->id, [
            'matter_id' => $ctx['matter']->id,
            'hearing_date' => now()->addDays(5)->toDateString(),
        ])->assertOk();

        $this->assertEquals('completed', $item->fresh()->status);
        $this->assertEquals(8, HearingPreparationItem::where('hearing_id', $ctx['hearing']->id)->count());
    }
}
