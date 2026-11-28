<?php

namespace Tests\Feature\Inertia;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    public function test_chamber_owner_can_login_and_see_dashboard(): void
    {
        $this->seed(\Database\Seeders\ProductionSeeder::class);
        $this->seed(\Database\Seeders\LocalChamberOwnerSeeder::class);

        $user = User::query()->where('email', 'admin@advocatesuite.local')->firstOrFail();

        $this->assertNotNull($user->current_chamber_id);

        $this->post('/login', [
            'email' => 'admin@advocatesuite.local',
            'password' => 'Password@123',
        ])->assertRedirect('/dashboard');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('counts')
                ->has('upcomingHearings'));
    }
}
