<?php

namespace Tests\Feature\Inertia;

use App\Models\Chamber;
use App\Models\User;
use App\Support\HomePath;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginLandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_can_view_inertia_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    public function test_dual_hat_user_lands_on_chamber_dashboard(): void
    {
        $chamber = Chamber::create([
            'name' => 'Dual',
            'slug' => 'dual-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => true,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'password' => 'Password@123',
        ]);
        $user->syncRoles(['platform_super_admin', 'chamber_owner']);

        $this->assertSame(route('dashboard'), HomePath::for($user));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_platform_only_user_lands_on_platform(): void
    {
        $user = User::factory()->create([
            'is_platform_admin' => true,
            'current_chamber_id' => null,
            'status' => 'active',
            'password' => 'Password@123',
        ]);
        $user->assignRole('platform_super_admin');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ])->assertRedirect(route('platform.dashboard'));
    }

    public function test_chamber_owner_lands_on_dashboard(): void
    {
        $chamber = Chamber::create([
            'name' => 'Owner',
            'slug' => 'owner-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => false,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'password' => 'Password@123',
        ]);
        $user->assignRole('chamber_owner');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ])->assertRedirect(route('dashboard'));
    }
}
