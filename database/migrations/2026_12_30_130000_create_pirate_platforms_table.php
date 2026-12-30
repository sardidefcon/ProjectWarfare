<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pirate_platforms', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('galaxy');
            $table->unsignedInteger('system');
            $table->unsignedTinyInteger('level');
            // Only this player sees it. The others are for everyone.
            $table->unsignedInteger('user_id')->nullable();
            $table->json('units');
            $table->unsignedBigInteger('fuel');
            $table->unsignedInteger('influence');
            // Timestamps in seconds, like the fleets.
            $table->unsignedInteger('expires_at');
            $table->unsignedInteger('destroyed_at')->nullable();
            $table->unsignedInteger('destroyed_by')->nullable();
            $table->timestamps();

            $table->index(['galaxy', 'expires_at']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('destroyed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('fleet_missions', function (Blueprint $table) {
            $table->foreignId('platform_id')->nullable()->after('type_to')->constrained('pirate_platforms')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fleet_missions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('platform_id');
        });
        Schema::dropIfExists('pirate_platforms');
    }
};
