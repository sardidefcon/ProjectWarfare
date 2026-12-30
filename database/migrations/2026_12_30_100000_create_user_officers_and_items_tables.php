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
        Schema::create('user_officers', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('officer', 20);
            // Timestamps in seconds, like the queues and the production of the bases.
            $table->unsignedInteger('hired_from');
            $table->unsignedInteger('hired_until');
            $table->timestamps();

            $table->unique(['user_id', 'officer']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('user_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('item', 20);
            $table->string('quality', 20);
            $table->unsignedInteger('amount')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'item', 'quality']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_items');
        Schema::dropIfExists('user_officers');
    }
};
