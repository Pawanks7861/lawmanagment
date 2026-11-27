<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('court_type')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('court_complexes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('court_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('case_number');
            $table->string('cnr_number')->nullable();
            $table->string('title')->nullable();
            $table->string('case_type')->nullable();
            $table->string('status')->default('active');
            $table->date('filing_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['chamber_id', 'case_number']);
            $table->index(['chamber_id', 'cnr_number']);
        });

        Schema::create('court_case_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->nullable()->constrained()->nullOnDelete();
            $table->string('party_name')->nullable();
            $table->string('side')->nullable();
            $table->timestamps();
        });

        Schema::create('case_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_court_case_id')->constrained('court_cases')->cascadeOnDelete();
            $table->string('relation_type');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_relations');
        Schema::dropIfExists('court_case_parties');
        Schema::dropIfExists('court_cases');
        Schema::dropIfExists('court_complexes');
        Schema::dropIfExists('courts');
    }
};