<?php

namespace OGame\Services;

use OGame\Factories\PlayerServiceFactory;
use OGame\GameObjects\Models\Enums\GameObjectType;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\Enums\PlanetType;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet;
use OGame\Models\Resources;

/**
 * Lets the missions treat an oil platform as if it were a base. It has no buildings and is not
 * in the table of planets: its garrison and its fuel are those of the platform.
 */
class PlatformPlanetService extends PlanetService
{
    public function __construct(PlayerServiceFactory $players, SettingsService $settings, private BlackTidePlayerService $pirates, private PiratePlatform $platform)
    {
        $base = new Planet();
        $base->id = 0;
        $base->name = __('t_interface.platforms.name', ['level' => $platform->level]);
        $base->galaxy = $platform->galaxy;
        $base->system = $platform->system;
        $base->planet = $settings->platformPosition();
        $base->planet_type = PlanetType::Platform->value;

        parent::__construct($players, $settings, $pirates, $base);
    }

    public function getPlatform(): PiratePlatform
    {
        return $this->platform;
    }

    public function getPlayer(): PlayerService
    {
        return $this->pirates;
    }

    /**
     * Nothing is produced or built on a platform.
     */
    public function update(): void
    {
    }

    public function save(): void
    {
        $this->platform->save();
    }

    public function getResources(): Resources
    {
        return new Resources(0, 0, $this->platform->fuel, 0);
    }

    public function deductResources(Resources $resources, bool $save_planet = true): void
    {
        $this->platform->fuel = max(0, $this->platform->fuel - (int)$resources->deuterium->get());
        if ($save_planet) {
            $this->save();
        }
    }

    public function getObjectLevel(string $machine_name): int
    {
        return 0;
    }

    public function getObjectAmount(string $machine_name): int
    {
        return $this->platform->units[$machine_name] ?? 0;
    }

    public function getShipUnits(): UnitCollection
    {
        return $this->garrison(ships: true);
    }

    public function getDefenseUnits(): UnitCollection
    {
        return $this->garrison(ships: false);
    }

    public function addUnit(string $machine_name, int $amount, bool $save_planet = true): void
    {
        $this->platform->units = [...$this->platform->units, $machine_name => $this->getObjectAmount($machine_name) + $amount];
        if ($save_planet) {
            $this->save();
        }
    }

    public function removeUnit(string $machine_name, int $amount, bool $save_planet = true): void
    {
        $this->addUnit($machine_name, -min($amount, $this->getObjectAmount($machine_name)), $save_planet);
    }

    public function removeUnits(UnitCollection $units, bool $save_planet): void
    {
        foreach ($units->units as $unit) {
            $this->removeUnit($unit->unitObject->machine_name, $unit->amount, false);
        }
        if ($save_planet) {
            $this->save();
        }
    }

    public function hasMoon(): bool
    {
        return false;
    }

    /**
     * @return array<string, int>
     */
    public function getBuildingArray(): array
    {
        return [];
    }

    private function garrison(bool $ships): UnitCollection
    {
        $units = new UnitCollection();
        foreach (ObjectService::getPirateObjects() as $object) {
            $amount = $this->getObjectAmount($object->machine_name);
            if ($amount > 0 && ($object->type === GameObjectType::Ship) === $ships) {
                $units->addUnit($object, $amount);
            }
        }

        return $units;
    }
}
