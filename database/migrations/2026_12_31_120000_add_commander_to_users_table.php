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
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar', 40)->default('commander')->after('username');
            // Whether the player has finished creating their commander, which is only offered once.
            $table->boolean('commander_created')->default(false)->after('first_login');
            // Until when the change of class that the campaign gives can be used.
            $table->timestamp('class_change_until')->nullable()->after('character_class_changed_at');
        });

        // Those who were already playing have nothing to create.
        DB::table('users')->update(['commander_created' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'commander_created', 'class_change_until']);
        });
    }
};
