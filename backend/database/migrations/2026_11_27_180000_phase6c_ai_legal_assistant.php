<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->boolean('enabled')->default(false);
                $table->string('provider', 40)->default('disabled');
                $table->string('model', 120)->nullable();
                $table->text('credentials')->nullable();
                $table->json('features')->nullable();
                $table->unsignedInteger('monthly_request_limit')->nullable();
                $table->unsignedInteger('per_user_monthly_limit')->nullable();
                $table->unsignedInteger('max_input_chars')->default(60000);
                $table->unsignedInteger('max_output_chars')->default(12000);
                $table->boolean('data_processing_acknowledged')->default(false);
                $table->timestamp('data_processing_acknowledged_at')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique('chamber_id', 'ai_settings_chamber_uq');
            });
        }

        if (! Schema::hasTable('ai_conversations')) {
            Schema::create('ai_conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('matter_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('court_case_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('feature', 60)->default('assistant');
                $table->string('provider', 40)->nullable();
                $table->string('model', 120)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['chamber_id', 'user_id', 'updated_at'], 'ai_conv_chamber_user_upd_idx');
                $table->index(['chamber_id', 'matter_id'], 'ai_conv_chamber_matter_idx');
            });
        }

        if (! Schema::hasTable('ai_messages')) {
            Schema::create('ai_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
                $table->string('role', 20);
                $table->longText('content');
                $table->json('sources')->nullable();
                $table->json('usage')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'id'], 'ai_msg_conv_id_idx');
            });
        }

        if (! Schema::hasTable('ai_generation_requests')) {
            Schema::create('ai_generation_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('feature', 60);
                $table->string('status', 30)->default('pending');
                $table->nullableMorphs('subject', 'ai_gen_subject_idx');
                $table->foreignId('matter_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
                $table->json('input_meta')->nullable();
                $table->longText('output_text')->nullable();
                $table->json('output_structured')->nullable();
                $table->json('sources')->nullable();
                $table->string('provider', 40)->nullable();
                $table->string('model', 120)->nullable();
                $table->string('error_message', 500)->nullable();
                $table->unsignedInteger('input_tokens')->nullable();
                $table->unsignedInteger('output_tokens')->nullable();
                $table->string('idempotency_key', 80)->nullable();
                $table->timestamps();
                $table->index(['chamber_id', 'feature', 'created_at'], 'ai_gen_chamber_feature_idx');
                $table->unique(['chamber_id', 'idempotency_key'], 'ai_gen_chamber_idem_uq');
            });
        }

        if (! Schema::hasTable('ai_document_chunks')) {
            Schema::create('ai_document_chunks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('document_id')->constrained()->cascadeOnDelete();
                $table->foreignId('document_version_id')->nullable()->constrained('document_versions')->nullOnDelete();
                $table->unsignedInteger('chunk_index');
                $table->unsignedInteger('page_number')->nullable();
                $table->string('location_label', 120)->nullable();
                $table->text('content');
                $table->string('content_hash', 64);
                $table->timestamps();
                $table->unique(['document_id', 'document_version_id', 'chunk_index'], 'ai_chunk_doc_ver_idx_uq');
                $table->index(['chamber_id', 'document_id'], 'ai_chunk_chamber_doc_idx');
            });
        }

        if (! Schema::hasTable('ai_research_sources')) {
            Schema::create('ai_research_sources', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->string('source_type', 40);
                $table->string('title');
                $table->string('citation', 255)->nullable();
                $table->string('court', 255)->nullable();
                $table->date('decision_or_publication_date')->nullable();
                $table->string('jurisdiction', 80)->nullable();
                $table->string('statute_code', 120)->nullable();
                $table->string('version_label', 120)->nullable();
                $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
                $table->string('external_url', 500)->nullable();
                $table->longText('body_text')->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['chamber_id', 'source_type', 'is_active'], 'ai_research_chamber_type_idx');
            });
        }

        if (! Schema::hasTable('ai_usage_records')) {
            Schema::create('ai_usage_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('feature', 60);
                $table->string('provider', 40)->nullable();
                $table->string('model', 120)->nullable();
                $table->unsignedInteger('input_tokens')->default(0);
                $table->unsignedInteger('output_tokens')->default(0);
                $table->unsignedInteger('request_chars')->default(0);
                $table->boolean('success')->default(true);
                $table->string('error_code', 60)->nullable();
                $table->foreignId('generation_request_id')->nullable()->constrained('ai_generation_requests')->nullOnDelete();
                $table->timestamps();
                $table->index(['chamber_id', 'created_at'], 'ai_usage_chamber_created_idx');
                $table->index(['chamber_id', 'user_id', 'created_at'], 'ai_usage_chamber_user_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_records');
        Schema::dropIfExists('ai_research_sources');
        Schema::dropIfExists('ai_document_chunks');
        Schema::dropIfExists('ai_generation_requests');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_settings');
    }
};
