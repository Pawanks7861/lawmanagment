<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hearings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('matter_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('hearing_type')->nullable();
            $table->string('bench')->nullable();
            $table->string('status')->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hearing_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->timestamps();
            $table->unique(['hearing_id', 'user_id']);
        });

        Schema::create('hearing_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
            $table->string('outcome')->nullable();
            $table->text('summary')->nullable();
            $table->date('next_hearing_date')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cause_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->date('list_date');
            $table->string('source')->nullable();
            $table->timestamps();
        });

        Schema::create('cause_list_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cause_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('serial_number')->nullable();
            $table->string('item_number')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('court_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('hearing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_number')->nullable();
            $table->date('order_date')->nullable();
            $table->text('summary')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_orders');
        Schema::dropIfExists('cause_list_entries');
        Schema::dropIfExists('cause_lists');
        Schema::dropIfExists('hearing_outcomes');
        Schema::dropIfExists('hearing_assignments');
        Schema::dropIfExists('hearings');
    }
};