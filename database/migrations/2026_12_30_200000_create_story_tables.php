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
        Schema::create('story_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('step', 30);
            // Timestamps in seconds, like the missions.
            $table->unsignedInteger('done_at');
            $table->boolean('rewarded')->default(false);
            $table->timestamps();

            // Two requests at once cannot do the same step twice.
            $table->unique(['user_id', 'step']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('story_drills', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->unsignedBigInteger('planet_id');
            $table->unsignedInteger('started_at');
            $table->unsignedInteger('hits_at');
            // Empty until the attack has passed.
            $table->boolean('saved')->nullable();
            $table->unsignedBigInteger('ships')->default(0);
            $table->unsignedBigInteger('exposed')->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('story_drills');
        Schema::dropIfExists('story_steps');
    }
};
