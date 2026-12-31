<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations. The installations are placed the first time that someone looks at the map.
     */
    public function up(): void
    {
        Schema::create('installations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('galaxy');
            $table->unsignedInteger('system');
            $table->string('type', 20);
            // The resource that a mine gives.
            $table->string('mineral', 10)->nullable();
            // When the works of each level end, as timestamps in seconds. The last one can be in the future.
            $table->json('completions');
            // What there is for the next level.
            $table->unsignedBigInteger('metal')->default(0);
            $table->unsignedBigInteger('crystal')->default(0);
            $table->unsignedBigInteger('deuterium')->default(0);
            $table->timestamps();

            $table->unique(['galaxy', 'system']);
        });

        // All that each player has given to an installation.
        Schema::create('installation_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('metal')->default(0);
            $table->unsignedBigInteger('crystal')->default(0);
            $table->unsignedBigInteger('deuterium')->default(0);
            $table->timestamps();

            $table->unique(['installation_id', 'user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installation_donations');
        Schema::dropIfExists('installations');
    }
};
