<?php

namespace Tests\Feature\Production;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_creates_roles_and_login_ready_chamber_owner(): void
    {
        $this->seed(ProductionSeeder::class);

        $this->assertTrue(Role::query()->where('name', 'platform_super_admin')->exists());
        $this->assertTrue(Permission::query()->where('name', 'clients.view')->exists());

        $this->assertSame(1, Chamber::query()->count());
        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, Client::query()->count());
        $this->assertSame(0, Matter::query()->count());
        $this->assertSame(0, Hearing::query()->count());
        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, Payment::query()->count());

        $owner = User::query()->where('email', 'admin@advocatesuite.local')->first();
        $this->assertNotNull($owner);
        $this->assertNotNull($owner->current_chamber_id);
        $this->assertTrue($owner->hasRole('chamber_owner'));
        $this->assertTrue($owner->hasRole('platform_super_admin'));
        $this->assertTrue((bool) $owner->is_platform_admin);
    }

    public function test_production_seeder_is_idempotent(): void
    {
        $this->seed(ProductionSeeder::class);
        $roleCount = Role::query()->count();
        $permCount = Permission::query()->count();

        $this->seed(ProductionSeeder::class);

        $this->assertSame($roleCount, Role::query()->count());
        $this->assertSame($permCount, Permission::query()->count());
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, Chamber::query()->count());
    }

    public function test_demo_seeder_blocked_in_production_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.env' => 'production']);

        $this->expectException(\RuntimeException::class);
        (new DemoSeeder)->run();
    }

    public function test_database_seeder_creates_chamber_owner_when_seed_demo_false(): void
    {
        putenv('SEED_DEMO=false');
        $_ENV['SEED_DEMO'] = 'false';
        $_SERVER['SEED_DEMO'] = 'false';

        Artisan::call('db:seed', ['--force' => true]);

        $this->assertSame(1, Chamber::query()->count());
        $this->assertTrue(Role::query()->where('name', 'chamber_owner')->exists());
        $this->assertTrue(
            User::query()->where('email', 'admin@advocatesuite.local')->exists()
        );

        putenv('SEED_DEMO');
        unset($_ENV['SEED_DEMO'], $_SERVER['SEED_DEMO']);
    }
}
