<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('category')->nullable()->after('document_type');
            $table->string('original_filename')->nullable()->after('file_path');
            $table->string('scan_status')->default('pending')->after('file_size');
            $table->text('description')->nullable()->after('title');
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->string('mime_type')->nullable()->after('file_path');
            $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
            $table->string('original_filename')->nullable()->after('file_size');
            $table->string('scan_status')->default('pending')->after('original_filename');
        });

        Schema::table('generated_documents', function (Blueprint $table) {
            $table->string('status')->default('draft')->after('title');
            $table->longText('body')->nullable()->after('status');
        });

        Schema::table('client_updates', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('visible_to_client');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('court_orders', function (Blueprint $table) {
            $table->foreignId('matter_id')->nullable()->after('chamber_id')->constrained()->nullOnDelete();
        });

        Schema::table('user_invitations', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('chamber_id')->constrained()->nullOnDelete();
            $table->json('matter_ids')->nullable()->after('client_id');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('portal_user_id')->nullable()->after('assigned_advocate_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('hearings', function (Blueprint $table) {
            $table->boolean('client_portal_approved')->default(false)->after('court_date_verified');
        });

        Schema::create('portal_matter_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'matter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_matter_access');

        Schema::table('hearings', function (Blueprint $table) {
            $table->dropColumn('client_portal_approved');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('portal_user_id');
        });

        Schema::table('user_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn('matter_ids');
        });

        Schema::table('court_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('matter_id');
        });

        Schema::table('client_updates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn('approved_at');
        });

        Schema::table('generated_documents', function (Blueprint $table) {
            $table->dropColumn(['status', 'body']);
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropColumn(['mime_type', 'file_size', 'original_filename', 'scan_status']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['category', 'original_filename', 'scan_status', 'description']);
        });
    }
};