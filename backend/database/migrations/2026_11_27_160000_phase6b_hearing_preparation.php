<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hearings', 'case_brief')) {
            Schema::table('hearings', function (Blueprint $table) {
                $table->text('case_brief')->nullable()->after('notes');
            });
        }
        if (! Schema::hasColumn('hearings', 'preparation_confirmed_at')) {
            Schema::table('hearings', function (Blueprint $table) {
                $table->timestamp('preparation_confirmed_at')->nullable()->after('preparation_status');
            });
        }
        if (! Schema::hasColumn('hearings', 'preparation_confirmed_by')) {
            Schema::table('hearings', function (Blueprint $table) {
                $table->unsignedBigInteger('preparation_confirmed_by')->nullable()->after('preparation_confirmed_at');
                $table->foreign('preparation_confirmed_by', 'hearings_prep_confirmed_by_fk')
                    ->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('hearing_preparation_templates')) {
            Schema::create('hearing_preparation_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('matter_category', 80)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->index(['chamber_id', 'matter_category', 'is_active'], 'hpt_chamber_cat_active_idx');
            });
        }

        if (! Schema::hasTable('hearing_preparation_template_items')) {
            Schema::create('hearing_preparation_template_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('hearing_preparation_template_id');
                $table->string('title');
                $table->text('description')->nullable();
                $table->boolean('is_required')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->foreign('hearing_preparation_template_id', 'hpti_template_fk')
                    ->references('id')->on('hearing_preparation_templates')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('hearing_preparation_items')) {
            Schema::create('hearing_preparation_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('template_item_id')->nullable();
                $table->string('title');
                $table->text('description')->nullable();
                $table->boolean('is_required')->default(true);
                $table->string('status', 32)->default('pending');
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->date('due_date')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedBigInteger('completed_by')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('task_id')->nullable();
                $table->unsignedBigInteger('document_id')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('template_item_id', 'hpi_template_item_fk')
                    ->references('id')->on('hearing_preparation_template_items')->nullOnDelete();
                $table->foreign('assigned_to', 'hpi_assigned_to_fk')->references('id')->on('users')->nullOnDelete();
                $table->foreign('completed_by', 'hpi_completed_by_fk')->references('id')->on('users')->nullOnDelete();
                $table->foreign('task_id', 'hpi_task_fk')->references('id')->on('tasks')->nullOnDelete();
                $table->foreign('document_id', 'hpi_document_fk')->references('id')->on('documents')->nullOnDelete();
                $table->index(['chamber_id', 'hearing_id', 'status'], 'hpi_chamber_hearing_status_idx');
                $table->index(['hearing_id', 'is_required', 'status'], 'hpi_hearing_req_status_idx');
            });
        }

        if (! Schema::hasTable('hearing_preparation_documents')) {
            Schema::create('hearing_preparation_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
                $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
                $table->foreignId('document_id')->constrained()->cascadeOnDelete();
                $table->string('label', 80)->nullable();
                $table->unsignedBigInteger('linked_by')->nullable();
                $table->timestamps();
                $table->foreign('linked_by', 'hpd_linked_by_fk')->references('id')->on('users')->nullOnDelete();
                $table->unique(['hearing_id', 'document_id'], 'hpd_hearing_document_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hearing_preparation_documents');
        Schema::dropIfExists('hearing_preparation_items');
        Schema::dropIfExists('hearing_preparation_template_items');
        Schema::dropIfExists('hearing_preparation_templates');

        if (Schema::hasColumn('hearings', 'preparation_confirmed_by')) {
            Schema::table('hearings', function (Blueprint $table) {
                $table->dropForeign('hearings_prep_confirmed_by_fk');
                $table->dropColumn('preparation_confirmed_by');
            });
        }
        Schema::table('hearings', function (Blueprint $table) {
            $cols = [];
            foreach (['case_brief', 'preparation_confirmed_at'] as $col) {
                if (Schema::hasColumn('hearings', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
