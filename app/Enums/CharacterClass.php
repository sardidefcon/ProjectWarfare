<?php

namespace OGame\Enums;

enum CharacterClass: int
{
    case COLLECTOR = 1;
    case GENERAL = 2;
    case DISCOVERER = 3;

    /**
     * Get the display name of the character class.
     */
    public function getName(): string
    {
        return match($this) {
            self::COLLECTOR => 'Industrialist',
            self::GENERAL => 'Admiral',
            self::DISCOVERER => 'Navigator',
        };
    }

    /**
     * Get the machine name (CSS class) of the character class.
     */
    public function getMachineName(): string
    {
        return match($this) {
            self::COLLECTOR => 'miner',
            self::GENERAL => 'warrior',
            self::DISCOVERER => 'explorer',
        };
    }

    /**
     * Get the class-specific ship ID.
     */
    public function getClassShipId(): int
    {
        return match($this) {
            self::COLLECTOR => 217, // Crawler
            self::GENERAL => 218, // Reaper
            self::DISCOVERER => 219, // Pathfinder
        };
    }

    /**
     * Get the class-specific ship name.
     */
    public function getClassShipName(): string
    {
        return match($this) {
            self::COLLECTOR => 'Engineering Vehicle',
            self::GENERAL => 'Command Cruiser',
            self::DISCOVERER => 'Survey Ship',
        };
    }

    /**
     * Get the cost to change to this class (in Dark Matter).
     */
    public function getChangeCost(): int
    {
        return 500000;
    }

    /**
     * Get all character class bonuses as an array.
     *
     * @return array<int, string>
     */
    public function getBonuses(): array
    {
        return match($this) {
            self::COLLECTOR => [
                '+25% resource production',
                '+10% electricity production',
                '+100% speed for cargo ships',
                '+25% cargo bay for cargo ships',
                '+50% Engineering Vehicle bonus',
                '+10% more usable Engineering Vehicles with Production Director',
                'Overload the Engineering Vehicles up to 150%',
                '+10% discount on acceleration (building)',
            ],
            self::GENERAL => [
                '+100% speed for combat ships',
                '+100% speed for Salvage Ships',
                '-50% Fuel consumption for all ships',
                '+20% cargo bay for Salvage Ships and Survey Ships',
                'A small chance to immediately destroy a Supercarrier once in a battle using a Patrol Boat.',
                'Wreckage at attack (transport to starting base)',
                '+2 combat research levels',
                '+2 fleet slots',
                '+5 additional Outpost Plots',
                'Detailed fleet speed settings',
                '+10% discount on acceleration (Naval Arsenal)',
            ],
            self::DISCOVERER => [
                '-25% research time',
                'Increased gain on successful expeditions',
                '+10% larger bases when establishing a base',
                'Wreckage created on expeditions will be visible in the Theater view.',
                '+2 expeditions',
                '-50% chance of expedition enemies',
                '+20% radar range',
                '75% loot from inactive players',
                '+10% discount on acceleration (research)',
            ],
        };
    }

    /**
     * Get the ship description for this class.
     */
    public function getShipDescription(): string
    {
        return match($this) {
            self::COLLECTOR => 'The Engineering Vehicle is a heavy tracked vehicle that increases the production of Foundries, Electronics Plants and Refineries. It is more agile than it looks but it is not particularly robust. Each Engineering Vehicle increases Materials production by 0.02%, Components production by 0.02% and Fuel production by 0.02%. As an Industrialist, production also increases. The maximum total bonus depends on the overall level of your production buildings.',
            self::GENERAL => 'There is hardly anything more destructive than a Command Cruiser. These warships combine firepower, thick armor, speed and capacity with the unique ability to recover a portion of the wreckage directly after a battle. However, this ability does not apply to combat against pirates or rogue fleets.',
            self::DISCOVERER => 'Survey Ships are fast and spacious, and were built for expeditions into uncharted waters. They can discover and recover wreckage during expeditions. Additionally, they can find items on expeditions. Total yield also increases.',
        };
    }
}
