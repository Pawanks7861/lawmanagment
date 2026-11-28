<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('designation')->nullable()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->boolean('is_platform_admin')->default(false)->after('avatar_path');
            $table->text('two_factor_secret')->nullable()->after('is_platform_admin');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            $table->foreignId('current_chamber_id')->nullable()->after('two_factor_confirmed_at')->constrained('chambers')->nullOnDelete();
            $table->string('status')->default('active')->after('current_chamber_id');
            $table->softDeletes();
        });

        Schema::table('chambers', function (Blueprint $table) {
            $table->foreign('primary_advocate_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chambers', function (Blueprint $table) {
            $table->dropForeign(['primary_advocate_user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_chamber_id']);
            $table->dropColumn([
                'designation', 'phone', 'avatar_path', 'is_platform_admin',
                'two_factor_secret', 'two_factor_confirmed_at', 'current_chamber_id', 'status', 'deleted_at',
            ]);
        });
    }
};