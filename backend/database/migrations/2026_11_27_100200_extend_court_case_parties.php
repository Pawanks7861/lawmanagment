<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('court_case_parties', function (Blueprint $table) {
            $table->string('advocate_name')->nullable()->after('side');
            $table->text('notes')->nullable()->after('advocate_name');
        });
    }

    public function down(): void
    {
        Schema::table('court_case_parties', function (Blueprint $table) {
            $table->dropColumn(['advocate_name', 'notes']);
        });
    }
};
