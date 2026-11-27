<?php

namespace Tests\Feature\StateMachines;

use App\Domain\Auth\Enums\UserAccountStatus;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserStatusAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $chamber = Chamber::create(['name' => 'Auth SM', 'slug' => 'auth-sm', 'is_active' => true]);
        $user = User::factory()->create([
            'email' => 'suspended@test.test',
            'password' => 'Password@123',
            'current_chamber_id' => $chamber->id,
            'status' => UserAccountStatus::Suspended->value,
        ]);
        $user->assignRole('advocate');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'suspended@test.test',
            'password' => 'Password@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertGuest();
    }

    public function test_inactive_user_blocked_on_api_after_auth(): void
    {
        $chamber = Chamber::create(['name' => 'Inactive SM', 'slug' => 'inactive-sm', 'is_active' => true]);
        $user = User::factory()->create([
            'current_chamber_id' => $chamber->id,
            'status' => UserAccountStatus::Inactive->value,
        ]);
        $user->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertStatus(403)
            ->assertJsonPath('code', 'account_inactive');
    }
}