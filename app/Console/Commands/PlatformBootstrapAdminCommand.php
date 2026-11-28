<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class PlatformBootstrapAdminCommand extends Command
{
    protected $signature = 'platform:bootstrap-admin
        {--name= : Administrator display name}
        {--email= : Administrator email}
        {--password= : Password (prefer interactive prompt; avoid shell history)}
        {--force-env= : Required confirmation of APP_ENV when not local/testing}
        {--allow-dev-db : Allow bootstrap against a database name containing advocate_suite (local only)}';

    protected $description = 'Create the initial Platform Super Admin (no hardcoded credentials)';

    public function handle(): int
    {
        $env = app()->environment();
        $dbName = (string) config('database.connections.'.config('database.default').'.database');
        $dbHost = (string) config('database.connections.'.config('database.default').'.host');

        $this->info("Environment: {$env}");
        $this->info("Database: {$dbHost} / {$dbName}");

        if ($env === 'production' || $env === 'staging') {
            $confirmEnv = (string) ($this->option('force-env') ?: $this->ask('Type the current APP_ENV to confirm target'));
            if ($confirmEnv !== $env) {
                $this->error('Environment confirmation failed. Aborting.');

                return self::FAILURE;
            }
        }

        if (str_contains(strtolower($dbName), 'advocate_suite') && ! $this->option('allow-dev-db')) {
            if ($env === 'production' || $env === 'staging') {
                $this->error('Refusing to bootstrap against a development-named database without --allow-dev-db.');

                return self::FAILURE;
            }
            if (! $this->confirm("Database name looks like development ({$dbName}). Continue?", false)) {
                $this->warn('Aborted.');

                return self::FAILURE;
            }
        }

        if (User::query()->where('is_platform_admin', true)->exists()) {
            $this->error('A platform Super Admin already exists. Refusing to create a duplicate.');

            return self::FAILURE;
        }

        if (! Role::query()->where('name', 'platform_super_admin')->where('guard_name', 'web')->exists()) {
            $this->error('Role platform_super_admin missing. Run: php artisan db:seed --class=ProductionSeeder');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Administrator name'));
        $email = (string) ($this->option('email') ?: $this->ask('Administrator email'));

        $password = $this->option('password');
        if (! is_string($password) || $password === '') {
            $password = (string) $this->secret('Password (hidden)');
            $confirm = (string) $this->secret('Confirm password');
            if ($password !== $confirm) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password) {
            $admin = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'designation' => 'Platform Super Admin',
                'status' => 'active',
                'is_platform_admin' => true,
                'must_change_password' => true,
                'email_verified_at' => now(),
                'current_chamber_id' => null,
            ]);

            $admin->assignRole('platform_super_admin');

            AuditLog::create([
                'chamber_id' => null,
                'user_id' => $admin->id,
                'event' => 'platform.admin.bootstrap',
                'auditable_type' => User::class,
                'auditable_id' => $admin->id,
                'old_values' => null,
                'new_values' => [
                    'email' => $admin->email,
                    'is_platform_admin' => true,
                    'must_change_password' => true,
                    'role' => 'platform_super_admin',
                    'note' => 'Initial platform Super Admin created via CLI; password not logged; 2FA enrollment required.',
                ],
                'ip_address' => null,
            ]);

            return $admin;
        });

        $this->info("Platform Super Admin created: {$user->email} (id={$user->id})");
        $this->warn('Password was not printed. Change password on first login if prompted.');
        $this->warn('Enroll TOTP 2FA before unrestricted platform administration.');

        // Ensure we never echo the password variable in logs.
        unset($password);

        return self::SUCCESS;
    }
}
