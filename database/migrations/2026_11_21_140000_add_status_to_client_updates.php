<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_updates', function (Blueprint $table) {
            $table->string('status')->nullable()->after('summary');
        });

        DB::table('client_updates')
            ->where('visible_to_client', true)
            ->update(['status' => 'published']);

        DB::table('client_updates')
            ->where(function ($query) {
                $query->where('visible_to_client', false)
                    ->orWhereNull('visible_to_client');
            })
            ->whereNull('status')
            ->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('client_updates', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};