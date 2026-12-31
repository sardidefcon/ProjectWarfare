<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('player_missions', function (Blueprint $table) {
            $table->unsignedInteger('claimed_at')->nullable()->after('done_at');
        });

        // The rewards of these missions arrived when they were done.
        DB::table('player_missions')->whereNotNull('done_at')->update(['claimed_at' => DB::raw('done_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('player_missions', function (Blueprint $table) {
            $table->dropColumn('claimed_at');
        });
    }
};
