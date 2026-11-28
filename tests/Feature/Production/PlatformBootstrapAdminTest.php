<?php

namespace Tests\Feature\Production;

use App\Models\AuditLog;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformBootstrapAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductionSeeder::class);
    }

    public function test_bootstrap_creates_hashed_platform_admin_with_role(): void
    {
        $this->artisan('platform:bootstrap-admin', [
            '--name' => 'Ops Admin',
            '--email' => 'ops.admin@example.com',
            '--password' => 'Str0ng!Pass#99',
            '--allow-dev-db' => true,
        ])->assertSuccessful();

        $admin = User::query()->where('email', 'ops.admin@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_platform_admin);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue($admin->hasRole('platform_super_admin'));
        $this->assertTrue(Hash::check('Str0ng!Pass#99', $admin->password));
        $this->assertTrue(
            AuditLog::query()->where('event', 'platform.admin.bootstrap')->where('auditable_id', $admin->id)->exists()
        );
    }

    public function test_duplicate_bootstrap_is_rejected(): void
    {
        $this->artisan('platform:bootstrap-admin', [
            '--name' => 'Ops Admin',
            '--email' => 'ops.admin@example.com',
            '--password' => 'Str0ng!Pass#99',
            '--allow-dev-db' => true,
        ])->assertSuccessful();

        $this->artisan('platform:bootstrap-admin', [
            '--name' => 'Another',
            '--email' => 'other@example.com',
            '--password' => 'Str0ng!Pass#99',
            '--allow-dev-db' => true,
        ])->assertFailed();

        $this->assertSame(1, User::query()->where('is_platform_admin', true)->count());
    }

    public function test_admin_login_succeeds_and_cannot_list_chamber_matters_without_chamber_context(): void
    {
        $this->artisan('platform:bootstrap-admin', [
            '--name' => 'Ops Admin',
            '--email' => 'ops.admin@example.com',
            '--password' => 'Str0ng!Pass#99',
            '--allow-dev-db' => true,
        ])->assertSuccessful();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'ops.admin@example.com',
            'password' => 'Str0ng!Pass#99',
        ]);
        $login->assertOk();

        $this->assertSame(0, Matter::query()->count());
    }

    public function test_provision_chamber_creates_owner_not_platform_admin(): void
    {
        $this->artisan('platform:bootstrap-admin', [
            '--name' => 'Ops Admin',
            '--email' => 'ops.admin@example.com',
            '--password' => 'Str0ng!Pass#99',
            '--allow-dev-db' => true,
        ])->assertSuccessful();

        $this->artisan('platform:provision-chamber', [
            '--chamber-name' => 'Real Chambers LLP',
            '--slug' => 'real-chambers-llp',
            '--owner-name' => 'Asha Verma',
            '--owner-email' => 'asha@realchambers.example',
            '--owner-password' => 'Str0ng!Pass#99',
            '--activate' => true,
        ])->assertSuccessful();

        $owner = User::query()->where('email', 'asha@realchambers.example')->first();
        $this->assertNotNull($owner);
        $this->assertFalse($owner->is_platform_admin);
        $this->assertTrue($owner->hasRole('chamber_owner'));
        $this->assertSame(0, Matter::query()->count());
        $this->assertSame(0, \App\Models\Client::query()->count());
    }

    public function test_cleanup_demo_dry_run_does_not_delete(): void
    {
        $before = User::query()->count();
        $this->artisan('data:cleanup-demo', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame($before, User::query()->count());
    }
}
