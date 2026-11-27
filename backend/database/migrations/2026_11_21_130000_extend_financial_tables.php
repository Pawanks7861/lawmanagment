<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_agreements', function (Blueprint $table) {
            $table->string('title')->nullable()->after('matter_id');
            $table->string('currency', 3)->default('INR')->after('amount');
        });

        Schema::table('fee_entries', function (Blueprint $table) {
            $table->foreignId('hearing_id')->nullable()->after('matter_id')->constrained()->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal');
            $table->decimal('amount_paid', 15, 2)->default(0)->after('total_amount');
            $table->decimal('outstanding_amount', 15, 2)->default(0)->after('amount_paid');
            $table->string('currency', 3)->default('INR')->after('outstanding_amount');
            $table->text('notes')->nullable()->after('status');
            $table->text('void_reason')->nullable()->after('notes');
            $table->timestamp('finalized_at')->nullable()->after('void_reason');
            $table->timestamp('voided_at')->nullable()->after('finalized_at');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('line_type')->default('professional_fee')->after('description');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_number')->nullable()->after('payment_number');
            $table->decimal('unallocated_amount', 15, 2)->default(0)->after('amount');
            $table->text('notes')->nullable()->after('reference');
            $table->json('receipt_metadata')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['receipt_number', 'unallocated_amount', 'notes', 'receipt_metadata']);
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['line_type', 'sort_order']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'discount_amount', 'amount_paid', 'outstanding_amount', 'currency',
                'notes', 'void_reason', 'finalized_at', 'voided_at',
            ]);
        });

        Schema::table('fee_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hearing_id');
        });

        Schema::table('fee_agreements', function (Blueprint $table) {
            $table->dropColumn(['title', 'currency']);
        });
    }
};