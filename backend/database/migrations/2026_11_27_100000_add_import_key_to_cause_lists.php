<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cause_lists', function (Blueprint $table) {
            $table->string('import_key', 64)->nullable()->after('notes');
            $table->unique(['chamber_id', 'import_key']);
        });
    }

    public function down(): void
    {
        Schema::table('cause_lists', function (Blueprint $table) {
            $table->dropUnique(['chamber_id', 'import_key']);
            $table->dropColumn('import_key');
        });
    }
};
