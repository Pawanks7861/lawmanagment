<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * First-chamber onboarding for clean production installs.
 * Platform Super Admin remains outside chamber legal records.
 */
class PlatformProvisionChamberCommand extends Command
{
    protected $signature = 'platform:provision-chamber
        {--chamber-name= : Chamber display name}
        {--slug= : URL slug}
        {--owner-name= : Chamber owner name}
        {--owner-email= : Chamber owner email}
        {--owner-password= : Owner password (prefer interactive)}
        {--activate : Mark chamber active immediately}';

    protected $description = 'Provision the first real chamber and chamber owner (no demo data)';

    public function handle(): int
    {
        if (app()->environment('production') === false) {
            $this->warn('Running outside production — ensure you intend to create a chamber in this database.');
        }

        $admin = User::query()->where('is_platform_admin', true)->first();
        if (! $admin) {
            $this->error('No platform Super Admin found. Run platform:bootstrap-admin first.');

            return self::FAILURE;
        }

        $chamberName = (string) ($this->option('chamber-name') ?: $this->ask('Chamber name'));
        $slug = (string) ($this->option('slug') ?: Str::slug($chamberName));
        $ownerName = (string) ($this->option('owner-name') ?: $this->ask('Chamber owner name'));
        $ownerEmail = (string) ($this->option('owner-email') ?: $this->ask('Chamber owner email'));
        $password = $this->option('owner-password');
        if (! is_string($password) || $password === '') {
            $password = (string) $this->secret('Owner password (hidden)');
            $confirm = (string) $this->secret('Confirm owner password');
            if ($password !== $confirm) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            [
                'chamber_name' => $chamberName,
                'slug' => $slug,
                'owner_name' => $ownerName,
                'owner_email' => $ownerEmail,
                'password' => $password,
            ],
            [
                'chamber_name' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'unique:chambers,slug'],
                'owner_name' => ['required', 'string', 'max:255'],
                'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $activate = (bool) $this->option('activate');

        [$chamber, $owner] = DB::transaction(function () use ($chamberName, $slug, $ownerName, $ownerEmail, $password, $activate, $admin) {
            $chamber = Chamber::query()->create([
                'name' => $chamberName,
                'slug' => $slug,
                'is_active' => $activate,
                'country' => 'India',
            ]);

            $owner = User::query()->create([
                'name' => $ownerName,
                'email' => $ownerEmail,
                'password' => $password,
                'designation' => 'Chamber Owner',
                'status' => 'active',
                'is_platform_admin' => false,
                'must_change_password' => true,
                'email_verified_at' => now(),
                'current_chamber_id' => $chamber->id,
            ]);
            $owner->assignRole('chamber_owner');

            ChamberMember::query()->create([
                'chamber_id' => $chamber->id,
                'user_id' => $owner->id,
                'designation' => 'Chamber Owner',
                'is_owner' => true,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $chamber->update(['primary_advocate_user_id' => $owner->id]);

            AuditLog::create([
                'chamber_id' => $chamber->id,
                'user_id' => $admin->id,
                'event' => 'platform.chamber.provision',
                'auditable_type' => Chamber::class,
                'auditable_id' => $chamber->id,
                'old_values' => null,
                'new_values' => [
                    'slug' => $chamber->slug,
                    'is_active' => $chamber->is_active,
                    'owner_email' => $owner->email,
                    'note' => 'Chamber provisioned via CLI; passwords not logged.',
                ],
                'ip_address' => null,
            ]);

            return [$chamber, $owner];
        });

        unset($password);

        $this->info("Chamber created: {$chamber->name} (id={$chamber->id}, active=".($chamber->is_active ? 'yes' : 'no').')');
        $this->info("Owner created: {$owner->email} (id={$owner->id})");
        $this->warn('Owner should change password and enroll 2FA. Platform admin does not receive chamber matter access via this command.');

        return self::SUCCESS;
    }
}
