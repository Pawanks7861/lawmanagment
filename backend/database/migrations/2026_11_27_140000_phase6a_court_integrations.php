<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->string('provider_type', 40)->default('manual')->after('provider');
            $table->timestamp('last_tested_at')->nullable()->after('status');
            $table->timestamp('last_synced_at')->nullable()->after('last_tested_at');
            $table->text('last_error')->nullable()->after('last_synced_at');
            $table->boolean('auto_sync_enabled')->default(false)->after('last_error');
            $table->unsignedInteger('sync_interval_minutes')->nullable()->after('auto_sync_enabled');
            $table->index(['chamber_id', 'provider']);
            $table->index(['chamber_id', 'status']);
        });

        Schema::table('external_sync_runs', function (Blueprint $table) {
            $table->foreignId('court_case_id')->nullable()->after('integration_connection_id')
                ->constrained('court_cases')->nullOnDelete();
            $table->string('trigger', 32)->default('manual')->after('court_case_id');
            $table->text('error_message')->nullable()->after('summary');
            $table->index(['chamber_id', 'court_case_id', 'created_at']);
            $table->index(['integration_connection_id', 'status']);
        });

        Schema::create('court_case_external_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('integration_connection_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 160);
            $table->string('external_case_number')->nullable();
            $table->string('cnr_number')->nullable();
            $table->string('court_name')->nullable();
            $table->string('state')->nullable();
            $table->string('district')->nullable();
            $table->string('case_type')->nullable();
            $table->unsignedSmallInteger('case_year')->nullable();
            $table->string('match_confidence', 40)->nullable();
            $table->json('link_metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['court_case_id', 'integration_connection_id'], 'case_connection_unique');
            $table->unique(['integration_connection_id', 'external_id'], 'connection_external_unique');
            $table->index(['chamber_id', 'court_case_id']);
            $table->index(['chamber_id', 'external_id']);
        });

        Schema::create('court_sync_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('external_sync_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('integration_connection_id')->constrained()->cascadeOnDelete();
            $table->string('field_key', 80);
            $table->string('category', 40)->default('case');
            $table->text('existing_value')->nullable();
            $table->text('proposed_value')->nullable();
            $table->json('existing_payload')->nullable();
            $table->json('proposed_payload')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('verification_status', 40)->default('unverified');
            $table->string('source_name')->nullable();
            $table->timestamp('retrieved_at')->nullable();
            $table->timestamp('source_record_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['chamber_id', 'court_case_id', 'status']);
            $table->index(['court_case_id', 'field_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_sync_proposals');
        Schema::dropIfExists('court_case_external_links');

        Schema::table('external_sync_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('court_case_id');
            $table->dropColumn(['trigger', 'error_message']);
        });

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropIndex(['chamber_id', 'provider']);
            $table->dropIndex(['chamber_id', 'status']);
            $table->dropColumn([
                'provider_type',
                'last_tested_at',
                'last_synced_at',
                'last_error',
                'auto_sync_enabled',
                'sync_interval_minutes',
            ]);
        });
    }
};
