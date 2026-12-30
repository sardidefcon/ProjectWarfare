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
        Schema::create('player_missions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('period', 10);
            $table->unsignedTinyInteger('slot');
            $table->string('kind', 30);
            $table->unsignedBigInteger('goal');
            $table->unsignedBigInteger('progress')->default(0);
            $table->unsignedInteger('merits');
            $table->unsignedInteger('influence');
            // Timestamps in seconds, like the fleets.
            $table->unsignedInteger('starts_at');
            $table->unsignedInteger('expires_at');
            $table->unsignedInteger('done_at')->nullable();
            $table->unsignedInteger('changed_at')->nullable();
            $table->timestamps();

            // Two requests at once cannot hand out the same missions twice.
            $table->unique(['user_id', 'period', 'starts_at', 'slot']);
            $table->index(['user_id', 'expires_at']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('merits')->default(0)->after('dark_matter');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('merits');
        });
        Schema::dropIfExists('player_missions');
    }
};
