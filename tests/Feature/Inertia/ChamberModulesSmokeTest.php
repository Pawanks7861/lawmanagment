<?php

namespace Tests\Feature\Inertia;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChamberModulesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_chamber_owner_can_open_ported_module_pages(): void
    {
        $chamber = Chamber::create([
            'name' => 'Smoke Chamber',
            'slug' => 'smoke-'.uniqid(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_platform_admin' => false,
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $user->assignRole('chamber_owner');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'designation' => 'Owner',
            'is_owner' => true,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $paths = [
            '/dashboard' => 'Dashboard',
            '/clients' => 'Clients/Index',
            '/matters' => 'Matters/Index',
            '/matters/court-cases' => 'CourtCases/Index',
            '/hearings' => 'Hearings/Index',
            '/hearings/calendar' => 'Hearings/Calendar',
            '/hearings/diary' => 'Hearings/Diary',
            '/my-legal-day' => 'MyLegalDay/Index',
            '/cause-lists' => 'CauseLists/Index',
            '/documents' => 'Documents/Index',
            '/documents/templates' => 'Documents/Templates',
            '/documents/generated' => 'Documents/Generated',
            '/documents/ai-drafting' => 'Documents/AiDrafting',
            '/tasks' => 'Tasks/Index',
            '/deadlines' => 'Deadlines/Index',
            '/fees' => 'Fees/Index',
            '/fees/entries' => 'Fees/Entries',
            '/fees/agreements' => 'Fees/Agreements',
            '/fees/expenses' => 'Fees/Expenses',
            '/fees/invoices' => 'Fees/Invoices',
            '/fees/payments' => 'Fees/Payments',
            '/team' => 'Team/Index',
            '/team/workload' => 'Team/Workload',
            '/reports' => 'Reports/Index',
            '/ai' => 'Ai/Index',
            '/ai/research' => 'Ai/Research',
            '/notifications' => 'Notifications/Index',
            '/settings' => 'Settings/Index',
            '/settings/courts' => 'Settings/Courts',
            '/settings/roles' => 'Settings/Roles',
            '/settings/integrations' => 'Settings/Integrations',
            '/settings/ai' => 'Settings/Ai',
            '/settings/security' => 'Settings/Security',
        ];

        foreach ($paths as $uri => $component) {
            $this->actingAs($user)
                ->get($uri)
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component($component));
        }
    }
}
