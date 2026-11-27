<?php

namespace Tests\Feature\StateMachines;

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

class TaskTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_completed_task_cannot_reopen_to_pending(): void
    {
        $context = $this->bootTaskContext();
        $task = Task::create([
            'chamber_id' => $context['chamber']->id,
            'matter_id' => $context['matter']->id,
            'title' => 'Follow up',
            'status' => 'completed',
            'created_by' => $context['user']->id,
        ]);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/tasks/{$task->id}/status", ['status' => 'pending']);

        $response->assertStatus(409)
            ->assertJsonPath('entity', 'task');
    }

    public function test_rejects_todo_alias_status(): void
    {
        $context = $this->bootTaskContext();
        $task = Task::create([
            'chamber_id' => $context['chamber']->id,
            'matter_id' => $context['matter']->id,
            'title' => 'Alias test',
            'status' => 'pending',
            'created_by' => $context['user']->id,
        ]);

        Sanctum::actingAs($context['user'], ['*']);

        $response = $this->patchJson("/api/v1/tasks/{$task->id}/status", ['status' => 'todo']);

        $response->assertStatus(422);
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter}
     */
    private function bootTaskContext(): array
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = Chamber::create(['name' => 'Task SM', 'slug' => 'task-sm', 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-T', 'name' => 'C']);
        $category = MatterCategory::create(['chamber_id' => $chamber->id, 'name' => 'Cat', 'slug' => 'cat', 'is_active' => true]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'matter_category_id' => $category->id,
            'matter_number' => 'M-1',
            'title' => 'Matter',
            'status' => 'open',
        ]);

        return ['user' => $user, 'chamber' => $chamber, 'matter' => $matter];
    }
}