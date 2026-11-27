<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformChamberStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_toggle_chamber_status_with_audit(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $chamber = Chamber::create([
            'name' => 'Status Chamber',
            'slug' => 'status-'.uniqid(),
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'is_platform_admin' => true,
            'status' => 'active',
        ]);
        $admin->assignRole('platform_super_admin');

        Sanctum::actingAs($admin, ['*']);

        $this->patchJson('/api/v1/platform/chambers/'.$chamber->id.'/status', [
            'is_active' => false,
            'reason' => 'Billing hold',
        ])->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('meta.audited', true);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'platform.chamber.status',
            'auditable_id' => $chamber->id,
        ]);

        $this->getJson('/api/v1/platform/chambers/'.$chamber->id)
            ->assertOk()
            ->assertJsonPath('meta.scope', 'platform_registry_only')
            ->assertJsonMissingPath('data.matters');
    }

    public function test_chamber_user_cannot_access_platform_chambers(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $chamber = Chamber::create([
            'name' => 'Denied',
            'slug' => 'denied-'.uniqid(),
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'is_platform_admin' => false,
        ]);
        $user->assignRole('chamber_owner');

        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/platform/chambers')->assertForbidden();
    }
}
