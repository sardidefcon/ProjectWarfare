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
        // Artwork of the base within its climate. Stored, so that adding scenes never changes existing bases.
        Schema::table('planets', function (Blueprint $table) {
            $table->unsignedSmallInteger('scene')->default(1)->after('planet_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->dropColumn('scene');
        });
    }
};
