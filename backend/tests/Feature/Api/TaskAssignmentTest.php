<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_task_assignment_and_reassign(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('chamber_owner');
        $assignee = User::factory()->create();

        $chamber = Chamber::create(['name' => 'Task Chamber', 'slug' => 'task-chamber', 'is_active' => true]);
        $owner->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $owner->id, 'status' => 'active']);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $assignee->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-TASK-001',
            'name' => 'Task Client',
        ]);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => 'Litigation',
            'slug' => 'litigation',
            'is_active' => true,
        ]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-TASK-001',
            'title' => 'Task matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        Sanctum::actingAs($owner, ['*']);

        $create = $this->postJson('/api/v1/tasks', [
            'matter_id' => $matter->id,
            'title' => 'Draft written submissions',
            'assigned_to' => $assignee->id,
            'due_date' => now()->addWeek()->toDateString(),
        ])->assertCreated();

        $taskId = $create->json('data.id');
        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'assigned_to' => $assignee->id,
        ]);

        $replacement = User::factory()->create();
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $replacement->id, 'status' => 'active']);

        $this->postJson('/api/v1/tasks/'.$taskId.'/reassign', [
            'assigned_to' => $replacement->id,
        ])->assertOk()->assertJsonPath('data.assigned_to', $replacement->id);

        $assignee->update(['current_chamber_id' => $chamber->id]);
        $assignee->assignRole('junior_advocate');
        Sanctum::actingAs($assignee, ['*']);

        $this->getJson('/api/v1/tasks/my-tasks')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertSame(0, Task::where('assigned_to', $assignee->id)->count());
    }
}