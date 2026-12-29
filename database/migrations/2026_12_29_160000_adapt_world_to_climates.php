<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OGame\Services\WorldSizeService;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Climates repeat every 4 continents. Round up, so that existing bases stay on the map.
        $galaxies = DB::table('settings')->where('key', 'number_of_galaxies')->value('value');
        $galaxies = max((int)($galaxies ?? 8), (int)DB::table('planets')->max('galaxy'));
        $this->set('number_of_galaxies', (int)ceil($galaxies / 4) * 4);

        // New servers have 99 regions per continent. Existing ones keep their size if they need it.
        if ((int)DB::table('planets')->max('system') > 99) {
            $this->set('systems_per_galaxy', 499);
        }

        // New servers have 10 locations per region. Existing ones keep 15 if they need them.
        // Expeditions go to the position after the last location, which used to be 16.
        $worldSize = resolve(WorldSizeService::class);
        if ($worldSize->highestPositionInUse(16) > 10) {
            $this->set('positions_per_system', 15);
        } else {
            $worldSize->moveExpeditionPosition(16, 11);
        }

        // Starting positions are now random.
        DB::table('settings')->whereIn('key', ['last_assigned_galaxy', 'last_assigned_system', 'planet_density_tier'])->delete();

        // Temperatures are now derived from the climate of the region.
        Schema::table('planets', function (Blueprint $table) {
            $table->dropColumn(['temp_min', 'temp_max']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->integer('temp_min')->default(20)->after('field_max');
            $table->integer('temp_max')->default(60)->after('temp_min');
        });
    }

    private function set(string $key, int $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
    }
};
