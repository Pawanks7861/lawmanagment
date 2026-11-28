<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomChamberRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_create_custom_role_and_sync_permissions(): void
    {
        $chamber = Chamber::create(['name' => 'Chamber Roles', 'slug' => 'chamber-roles', 'is_active' => true]);
        $owner = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $owner->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $owner->id,
            'status' => 'active',
            'is_owner' => true,
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($owner, ['*']);

        $create = $this->postJson('/api/v1/roles', [
            'slug' => 'billing-readonly',
            'permissions' => ['invoices.view', 'reports.view'],
        ]);

        $create->assertCreated();
        $roleName = $create->json('data.name');
        $this->assertSame('c'.$chamber->id.'.billing-readonly', $roleName);

        $role = Role::findByName($roleName, 'web');
        $this->assertTrue($role->hasPermissionTo('invoices.view'));
    }

    public function test_cannot_assign_platform_super_admin_role(): void
    {
        $chamber = Chamber::create(['name' => 'Chamber Assign', 'slug' => 'chamber-assign', 'is_active' => true]);
        $owner = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $owner->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $owner->id,
            'status' => 'active',
            'is_owner' => true,
        ]);

        $member = User::factory()->create(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $member->id, 'status' => 'active']);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($owner, ['*']);

        $this->postJson('/api/v1/users/'.$member->id.'/roles', [
            'roles' => ['platform_super_admin'],
        ])->assertForbidden();
    }
}