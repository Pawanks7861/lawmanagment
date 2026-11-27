<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hearings', function (Blueprint $table) {
            $table->foreignId('court_id')->nullable()->after('court_case_id')->constrained()->nullOnDelete();
            $table->time('hearing_time')->nullable()->after('scheduled_at');
            $table->string('approximate_time')->nullable()->after('hearing_time');
            $table->string('courtroom')->nullable()->after('bench');
            $table->string('item_number')->nullable()->after('courtroom');
            $table->text('purpose')->nullable()->after('hearing_type');
            $table->foreignId('assigned_advocate_id')->nullable()->after('purpose')->constrained('users')->nullOnDelete();
            $table->foreignId('supporting_advocate_id')->nullable()->after('assigned_advocate_id')->constrained('users')->nullOnDelete();
            $table->string('preparation_status')->nullable()->after('status');
            $table->string('listing_status')->nullable()->after('preparation_status');
            $table->text('remarks')->nullable()->after('notes');
            $table->boolean('court_date_verified')->default(false)->after('remarks');
            $table->json('metadata')->nullable()->after('court_date_verified');
        });

        Schema::create('hearing_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
            $table->string('event_type');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['hearing_id', 'created_at']);
        });

        Schema::table('cause_lists', function (Blueprint $table) {
            $table->foreignId('advocate_id')->nullable()->after('court_id')->constrained('users')->nullOnDelete();
            $table->string('source_type')->default('manual')->after('source');
            $table->boolean('verified')->default(false)->after('source_type');
            $table->timestamp('verified_at')->nullable()->after('verified');
            $table->text('notes')->nullable()->after('verified_at');
        });

        Schema::table('cause_list_entries', function (Blueprint $table) {
            $table->string('case_number')->nullable()->after('court_case_id');
            $table->string('cnr_number')->nullable()->after('case_number');
            $table->foreignId('advocate_id')->nullable()->after('cnr_number')->constrained('users')->nullOnDelete();
            $table->string('match_status')->default('unmatched')->after('remarks');
            $table->timestamp('matched_at')->nullable()->after('match_status');
        });

        Schema::table('legal_deadlines', function (Blueprint $table) {
            $table->string('basis')->nullable()->after('deadline_type');
            $table->string('source')->nullable()->after('basis');
            $table->string('verification_status')->default('unverified')->after('source');
            $table->foreignId('created_by')->nullable()->after('assigned_to')->constrained('users')->nullOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('hearing_id')->nullable()->after('matter_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hearing_id');
        });

        Schema::table('legal_deadlines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['basis', 'source', 'verification_status']);
        });

        Schema::table('cause_list_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('advocate_id');
            $table->dropColumn(['case_number', 'cnr_number', 'match_status', 'matched_at']);
        });

        Schema::table('cause_lists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('advocate_id');
            $table->dropColumn(['source_type', 'verified', 'verified_at', 'notes']);
        });

        Schema::dropIfExists('hearing_histories');

        Schema::table('hearings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('court_id');
            $table->dropConstrainedForeignId('assigned_advocate_id');
            $table->dropConstrainedForeignId('supporting_advocate_id');
            $table->dropColumn([
                'hearing_time', 'approximate_time', 'courtroom', 'item_number', 'purpose',
                'preparation_status', 'listing_status', 'remarks', 'court_date_verified', 'metadata',
            ]);
        });
    }
};