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
        Schema::create('player_seasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedSmallInteger('season');
            $table->unsignedInteger('merits')->default(0);
            // When the player bought the pass, in seconds like the missions.
            $table->unsignedInteger('pass_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'season']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('season_claims', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedSmallInteger('season');
            $table->unsignedSmallInteger('level');
            $table->string('track', 10);
            $table->timestamps();

            // Two taps at once cannot collect the same reward twice.
            $table->unique(['user_id', 'season', 'level', 'track']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('user_cosmetics', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('kind', 10);
            $table->string('name', 30);
            $table->timestamps();

            $table->unique(['user_id', 'kind', 'name']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['flag', 'emblem', 'title', 'frame'] as $kind) {
                $table->string($kind, 30)->nullable()->after('avatar');
            }
        });

        // The merits that players have kept so far were promised for the first season.
        DB::table('player_seasons')->insertUsing(
            ['user_id', 'season', 'merits', 'created_at', 'updated_at'],
            DB::table('users')->where('merits', '>', 0)->selectRaw('id, 1, merits, now(), now()')
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['frame', 'title', 'emblem', 'flag']);
        });
        Schema::dropIfExists('user_cosmetics');
        Schema::dropIfExists('season_claims');
        Schema::dropIfExists('player_seasons');
    }
};
