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
        Schema::create('planet_boosters', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('planet_id');
            $table->string('resource', 20);
            $table->string('quality', 20);
            $table->unsignedSmallInteger('percent');
            // Timestamps in seconds, like the production of the bases.
            $table->unsignedInteger('starts_at');
            $table->unsignedInteger('ends_at');
            $table->timestamps();

            $table->unique(['planet_id', 'resource']);
            $table->foreign('planet_id')->references('id')->on('planets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planet_boosters');
    }
};
