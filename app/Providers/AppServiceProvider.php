<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\CourtOrder;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\Hearing;
use App\Models\IntegrationConnection;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\Payment;
use App\Models\PhysicalFile;
use App\Models\Task;
use App\Models\UserInvitation;
use App\Services\Malware\HttpMalwareScanner;
use App\Services\Malware\MalwareScannerInterface;
use App\Services\Malware\NullMalwareScanner;
use App\Notifications\Channels\AppDatabaseChannel;
use App\Policies\ClientPolicy;
use App\Policies\CourtOrderPolicy;
use App\Policies\IntegrationConnectionPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\DocumentTemplatePolicy;
use App\Policies\HearingPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\MatterPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PhysicalFilePolicy;
use App\Policies\TaskPolicy;
use App\Policies\UserInvitationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use PragmaRX\Google2FA\Google2FA;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Google2FA::class, fn () => new Google2FA);

        $this->app->bind(MalwareScannerInterface::class, function ($app) {
            if (! config('malware.scanner_enabled')) {
                return $app->make(NullMalwareScanner::class);
            }

            return match (config('malware.driver')) {
                'http' => $app->make(HttpMalwareScanner::class),
                default => $app->make(NullMalwareScanner::class),
            };
        });
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Platform Super Admin may perform any ability in the system.
        Gate::before(function ($user, string $ability) {
            if ($user instanceof \App\Models\User
                && ($user->is_platform_admin || $user->hasRole('platform_super_admin'))) {
                return true;
            }

            return null;
        });

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Matter::class, MatterPolicy::class);
        Gate::policy(Hearing::class, HearingPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(DocumentTemplate::class, DocumentTemplatePolicy::class);
        Gate::policy(CourtOrder::class, CourtOrderPolicy::class);
        Gate::policy(PhysicalFile::class, PhysicalFilePolicy::class);
        Gate::policy(UserInvitation::class, UserInvitationPolicy::class);
        Gate::policy(IntegrationConnection::class, IntegrationConnectionPolicy::class);

        Notification::extend('app_database', fn ($app) => $app->make(AppDatabaseChannel::class));
    }
}