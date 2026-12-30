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
        Schema::create('auctions', function (Blueprint $table) {
            $table->id();
            $table->string('item', 20);
            $table->string('quality', 20);
            $table->unsignedInteger('minimum');
            // Timestamps in seconds, like the queues.
            $table->unsignedInteger('ends_at');
            $table->unsignedInteger('closed_at')->nullable()->index();
            $table->unsignedInteger('winner_id')->nullable();
            $table->timestamps();

            $table->foreign('winner_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('auction_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            // The base that paid, which gets the resources back.
            $table->unsignedBigInteger('planet_id');
            $table->unsignedBigInteger('metal');
            $table->unsignedBigInteger('crystal');
            $table->unsignedBigInteger('deuterium');
            $table->unsignedBigInteger('value');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('user_imports', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->date('day');
            $table->string('item', 20);
            $table->string('quality', 20);
            $table->timestamps();

            $table->unique(['user_id', 'day']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_imports');
        Schema::dropIfExists('auction_bids');
        Schema::dropIfExists('auctions');
    }
};
