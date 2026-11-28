<?php

namespace App\Console\Commands;

use App\Models\Chamber;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Controlled demo-data identification. Default is DRY RUN — never deletes without explicit flags + confirmations.
 */
class DataCleanupDemoCommand extends Command
{
    protected $signature = 'data:cleanup-demo
        {--dry-run : Report only (default behavior if neither execute flag is set)}
        {--execute : Perform deletion after confirmations (dangerous)}
        {--confirm-database= : Must match configured DB name when --execute}
        {--confirm-phrase= : Must be DELETE-DEMO-DATA when --execute}
        {--allow-dev-db : Required to execute against advocate_suite}';

    protected $description = 'Identify (and optionally remove) known demo/seed provenance records';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $dryRun = ! $execute || (bool) $this->option('dry-run');

        $env = app()->environment();
        $dbName = (string) config('database.connections.'.config('database.default').'.database');
        $dbHost = (string) config('database.connections.'.config('database.default').'.host');

        $this->info("Mode: ".($dryRun && ! $execute ? 'DRY RUN' : ($execute ? 'EXECUTE' : 'DRY RUN')));
        $this->info("Environment: {$env}");
        $this->info("Database: {$dbHost} / {$dbName}");

        if ($execute) {
            if ($this->option('confirm-database') !== $dbName) {
                $this->error('--confirm-database must exactly match the configured database name.');

                return self::FAILURE;
            }
            if ($this->option('confirm-phrase') !== 'DELETE-DEMO-DATA') {
                $this->error('--confirm-phrase must be DELETE-DEMO-DATA');

                return self::FAILURE;
            }
            if (str_contains(strtolower($dbName), 'advocate_suite') && ! $this->option('allow-dev-db')) {
                $this->error('Refusing execute against development-named DB without --allow-dev-db.');

                return self::FAILURE;
            }
            if ($env === 'production') {
                $this->error('Execute mode is blocked for APP_ENV=production in this release. Provision a clean database instead.');

                return self::FAILURE;
            }
            if (! $this->confirm('This will permanently delete identified demo records. Continue?', false)) {
                return self::FAILURE;
            }
        }

        $demoEmails = User::query()
            ->where(function ($q) {
                $q->where('email', 'like', '%@advocatesuite.test')
                    ->orWhere('email', 'like', '%@demo-client.test')
                    ->orWhere('email', 'like', '%@kumarassociates.test');
            })
            ->get(['id', 'email', 'name', 'is_platform_admin']);

        $demoChambers = Chamber::query()
            ->where('slug', 'kumar-associates')
            ->orWhere('email', 'like', '%@kumarassociates.test')
            ->get(['id', 'name', 'slug']);

        $this->table(['Type', 'Count', 'Notes'], [
            ['demo_users', $demoEmails->count(), 'Emails matching known demo domains'],
            ['demo_chambers', $demoChambers->count(), 'slug=kumar-associates or demo chamber email'],
        ]);

        if ($demoEmails->isNotEmpty()) {
            $this->line('Demo users:');
            foreach ($demoEmails as $user) {
                $this->line("  #{$user->id} {$user->email} (platform_admin=".($user->is_platform_admin ? 'yes' : 'no').')');
            }
        }

        if ($demoChambers->isNotEmpty()) {
            $this->line('Demo chambers:');
            foreach ($demoChambers as $chamber) {
                $counts = [
                    'clients' => DB::table('clients')->where('chamber_id', $chamber->id)->count(),
                    'matters' => DB::table('matters')->where('chamber_id', $chamber->id)->count(),
                    'hearings' => DB::table('hearings')->where('chamber_id', $chamber->id)->count(),
                    'invoices' => DB::table('invoices')->where('chamber_id', $chamber->id)->count(),
                    'documents' => DB::table('documents')->where('chamber_id', $chamber->id)->count(),
                ];
                $this->line("  #{$chamber->id} {$chamber->slug} ".json_encode($counts));
            }
        }

        $this->warn('Ambiguous records (non-demo domain users, non-kumar chambers) are PRESERVED and not listed for deletion.');
        $this->warn('Audit logs and migration history are never deleted by this command.');

        if ($dryRun || ! $execute) {
            $this->info('Dry run complete — no records deleted.');

            return self::SUCCESS;
        }

        // Execute path: only delete clearly identified demo chamber tree + demo emails.
        // Prefer clean DB for production; this path is for non-production controlled cleanup.
        DB::transaction(function () use ($demoChambers, $demoEmails) {
            foreach ($demoChambers as $chamber) {
                $id = $chamber->id;
                // Child tables with chamber_id — order matters for FKs; use model cascades where defined.
                foreach ([
                    'payment_allocations', 'payments', 'invoice_items', 'invoices', 'fee_entries', 'fee_agreements', 'matter_expenses',
                    'document_shares', 'document_versions', 'documents',
                    'cause_list_entries', 'cause_lists',
                    'hearings', 'court_cases', 'matter_parties', 'matter_events', 'matters', 'parties', 'clients',
                    'tasks', 'legal_deadlines', 'courts', 'matter_categories',
                    'app_notifications', 'activity_logs', 'chamber_members', 'chamber_settings',
                ] as $table) {
                    if (DB::getSchemaBuilder()->hasTable($table) && DB::getSchemaBuilder()->hasColumn($table, 'chamber_id')) {
                        DB::table($table)->where('chamber_id', $id)->delete();
                    }
                }
                Chamber::query()->where('id', $id)->delete();
            }

            foreach ($demoEmails as $user) {
                // Do not delete a platform admin created via secure bootstrap (non-.test email).
                if ($user->is_platform_admin && ! str_ends_with(strtolower($user->email), '.test')) {
                    continue;
                }
                DB::table('model_has_roles')->where('model_id', $user->id)->where('model_type', User::class)->delete();
                User::query()->where('id', $user->id)->forceDelete();
            }
        });

        $this->info('Execute complete for identified demo provenance records.');

        return self::SUCCESS;
    }
}
