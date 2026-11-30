<?php

namespace Tests\Feature\Auth;

use App\Models\Chamber;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Ensures /api/v1/auth/me exposes the fields the Next.js homePathForUser() logic uses.
 */
class AuthMeLandingFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_dual_hat_user_me_payload_supports_chamber_first_landing(): void
    {
        $chamber = Chamber::create([
            'name' => 'Dual Hat Chamber',
            'slug' => 'dual-hat-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => true,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $user->syncRoles(['platform_super_admin', 'chamber_owner']);

        Sanctum::actingAs($user, ['*']);

        $payload = $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.is_platform_admin', true)
            ->assertJsonPath('user.current_chamber_id', $chamber->id)
            ->assertJsonPath('has_chamber_workspace', true)
            ->json();

        $this->assertContains('chamber_owner', $payload['roles']);
        $this->assertContains('platform_super_admin', $payload['roles']);
        $this->assertIsList($payload['roles']);
    }

    public function test_platform_only_user_me_has_no_chamber_context(): void
    {
        $user = User::factory()->create([
            'is_platform_admin' => true,
            'current_chamber_id' => null,
            'status' => 'active',
        ]);
        $user->assignRole('platform_super_admin');

        Sanctum::actingAs($user, ['*']);

        $payload = $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.is_platform_admin', true)
            ->assertJsonPath('user.current_chamber_id', null)
            ->assertJsonPath('has_chamber_workspace', false)
            ->json();

        $this->assertContains('platform_super_admin', $payload['roles']);
        $this->assertNotContains('chamber_owner', $payload['roles']);
    }

    public function test_chamber_owner_me_is_not_platform_admin(): void
    {
        $chamber = Chamber::create([
            'name' => 'Owner Chamber',
            'slug' => 'owner-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => false,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $user->assignRole('chamber_owner');

        Sanctum::actingAs($user, ['*']);

        $roles = $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.is_platform_admin', false)
            ->assertJsonPath('user.current_chamber_id', $chamber->id)
            ->json('roles');

        $this->assertContains('chamber_owner', $roles);
    }

    public function test_chamber_user_still_forbidden_from_platform_dashboard(): void
    {
        $chamber = Chamber::create([
            'name' => 'Staff Chamber',
            'slug' => 'staff-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => false,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $user->assignRole('chamber_owner');

        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/platform/dashboard')->assertForbidden();
    }

    public function test_platform_admin_can_access_platform_dashboard_when_two_factor_disabled(): void
    {
        config(['features.two_factor' => false]);

        $user = User::factory()->create([
            'is_platform_admin' => true,
            'current_chamber_id' => null,
            'status' => 'active',
            'two_factor_confirmed_at' => null,
        ]);
        $user->assignRole('platform_super_admin');

        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/platform/dashboard')->assertOk();
    }
}
