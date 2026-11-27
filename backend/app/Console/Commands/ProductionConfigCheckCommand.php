<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ProductionConfigCheckCommand extends Command
{
    protected $signature = 'production:check-config {--strict : Exit non-zero on any warning}';

    protected $description = 'Validate production-oriented configuration without exposing secrets';

    public function handle(): int
    {
        $warnings = [];
        $failures = [];

        if (config('app.debug') === true && app()->environment('production')) {
            $failures[] = 'APP_DEBUG must be false in production.';
        }

        if (! config('app.key')) {
            $failures[] = 'APP_KEY is missing.';
        }

        if (app()->environment('production') && config('session.secure') !== true) {
            $failures[] = 'SESSION_SECURE_COOKIE should be true behind HTTPS.';
        }

        if (app()->environment('production') && config('court_providers.mock_enabled') === true) {
            $failures[] = 'COURT_PROVIDER_MOCK_ENABLED must be false in production.';
        }

        if (config('mail.default') === 'log' && app()->environment('production')) {
            $warnings[] = 'MAIL_MAILER=log — email delivery not configured (in-app notifications only).';
        }

        if (! (bool) config('malware.scanner_enabled', false)) {
            $warnings[] = 'Malware scanner disabled — unscanned uploads must remain gated.';
        }

        if (app()->environment('production') && (bool) env('AI_ALLOW_MOCK_IN_PRODUCTION', false)) {
            $warnings[] = 'AI_ALLOW_MOCK_IN_PRODUCTION is enabled — mock AI responses are allowed.';
        }

        if (config('queue.default') === 'sync' && app()->environment('production')) {
            $warnings[] = 'QUEUE_CONNECTION=sync is not suitable for production background work.';
        }

        foreach ($failures as $f) {
            $this->error('[FAIL] '.$f);
        }
        foreach ($warnings as $w) {
            $this->warn('[WARN] '.$w);
        }

        if ($failures === [] && $warnings === []) {
            $this->info('Production config checks passed.');
        }

        if ($failures !== [] || ($this->option('strict') && $warnings !== [])) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
