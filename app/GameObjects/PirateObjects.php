<?php

namespace OGame\GameObjects;

use OGame\GameObjects\Models\DefenseObject;
use OGame\GameObjects\Models\Fields\GameObjectAssets;
use OGame\GameObjects\Models\Fields\GameObjectPrice;
use OGame\GameObjects\Models\Fields\GameObjectProperties;
use OGame\GameObjects\Models\Fields\GameObjectRapidfire;
use OGame\GameObjects\Models\ShipObject;
use OGame\GameObjects\Models\UnitObject;

/**
 * Units of the Black Tide, the pirates who take oil platforms. Players cannot build them: their
 * price only says how much wreckage they leave.
 */
class PirateObjects
{
    /**
     * Returns all units of the pirates.
     *
     * @return array<ShipObject|DefenseObject>
     */
    public static function get(): array
    {
        // --- Armed Boat ---
        $armedBoat = self::describe(new ShipObject(), 601, 'armed_boat', 'armedBoat');
        $armedBoat->price = new GameObjectPrice(2000, 800, 0, 0);
        $armedBoat->rapidfire = [new GameObjectRapidfire('espionage_probe', 5)];
        $armedBoat->properties = new GameObjectProperties($armedBoat, 2800, 5, 60, 15000, 0, 0);

        // --- Trawler Mothership ---
        $trawler = self::describe(new ShipObject(), 602, 'trawler_mothership', 'trawlerMothership');
        $trawler->price = new GameObjectPrice(18000, 7000, 0, 0);
        $trawler->rapidfire = [new GameObjectRapidfire('espionage_probe', 5)];
        $trawler->properties = new GameObjectProperties($trawler, 25000, 50, 300, 5000, 0, 0);

        // --- RPG Nest ---
        $rpgNest = self::describe(new DefenseObject(), 611, 'rpg_nest', 'rpgNest');
        $rpgNest->price = new GameObjectPrice(2000, 0, 0, 0);
        $rpgNest->properties = new GameObjectProperties($rpgNest, 2000, 10, 100, 0, 0, 0);

        // --- Heavy Machine Gun ---
        $machineGun = self::describe(new DefenseObject(), 612, 'heavy_machine_gun', 'heavyMachineGun');
        $machineGun->price = new GameObjectPrice(4000, 1000, 0, 0);
        $machineGun->properties = new GameObjectProperties($machineGun, 5000, 30, 130, 0, 0, 0);

        // --- Improvised Rocket Launcher ---
        $rockets = self::describe(new DefenseObject(), 613, 'improvised_launcher', 'improvisedLauncher');
        $rockets->price = new GameObjectPrice(22000, 8000, 0, 0);
        $rockets->properties = new GameObjectProperties($rockets, 30000, 100, 1000, 0, 0, 0);

        return [$armedBoat, $trawler, $rpgNest, $machineGun, $rockets];
    }

    /**
     * @template T of ShipObject|DefenseObject
     * @param T $unit
     * @return T
     */
    private static function describe(UnitObject $unit, int $id, string $machineName, string $className): UnitObject
    {
        $unit->id = $id;
        $unit->machine_name = $machineName;
        $unit->class_name = $className;
        $unit->title = __("t_resources.{$machineName}.title");
        $unit->description = __("t_resources.{$machineName}.description");
        $unit->description_long = __("t_resources.{$machineName}.description");
        $unit->requirements = [];
        $unit->assets = new GameObjectAssets();
        $unit->assets->imgSmall = "{$machineName}.webp";
        $unit->assets->imgMicro = "{$machineName}.webp";

        return $unit;
    }
}
