<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_confirmed_at');
            }
            if (! Schema::hasColumn('users', 'two_factor_failed_attempts')) {
                $table->unsignedSmallInteger('two_factor_failed_attempts')->default(0)->after('two_factor_recovery_codes');
            }
            if (! Schema::hasColumn('users', 'two_factor_locked_until')) {
                $table->timestamp('two_factor_locked_until')->nullable()->after('two_factor_failed_attempts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('users', 'two_factor_locked_until') ? 'two_factor_locked_until' : null,
                Schema::hasColumn('users', 'two_factor_failed_attempts') ? 'two_factor_failed_attempts' : null,
                Schema::hasColumn('users', 'two_factor_recovery_codes') ? 'two_factor_recovery_codes' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};