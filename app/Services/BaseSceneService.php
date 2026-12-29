<?php

namespace OGame\Services;

use OGame\Enums\Climate;

/**
 * Artwork of a base on the Resources and Facilities pages: a background for its climate
 * with one transparent layer on top for each building that has been constructed.
 */
class BaseSceneService
{
    /**
     * Buildings with their own layer per page, from back to front.
     */
    public const array LAYERS = [
        'resources' => [
            'metal_mine',
            'metal_store',
            'solar_plant',
            'crystal_store',
            'deuterium_synthesizer',
            'deuterium_store',
            'crystal_mine',
            'fusion_plant',
        ],
        'facilities' => [
            'research_lab',
            'nano_factory',
            'robot_factory',
            'shipyard',
            'alliance_depot',
            'missile_silo',
            'space_dock',
            'terraformer',
        ],
    ];

    /**
     * Picks the scene that a new base in this climate will keep.
     */
    public function pick(Climate $climate): int
    {
        return random_int(1, $this->count($climate));
    }

    /**
     * Image paths for a page of the given base, from back to front. The first one is the background.
     *
     * @param key-of<self::LAYERS> $page
     * @return array<int, string>
     */
    public function images(PlanetService $planet, string $page): array
    {
        $climate = $planet->getClimate();

        // Fall back to the first scene if the stored one is no longer available.
        $scene = $planet->getScene() <= $this->count($climate) ? $planet->getScene() : 1;
        $directory = "img/bases/{$climate->value}/{$scene}/{$page}";

        $images = ["{$directory}/background.webp"];
        foreach (self::LAYERS[$page] as $building) {
            if ($planet->getObjectLevel($building) > 0) {
                $images[] = "{$directory}/{$building}.webp";
            }
        }

        return $images;
    }

    /**
     * Number of scenes available for a climate.
     */
    private function count(Climate $climate): int
    {
        return (int)config("climate.scenes.{$climate->value}");
    }
}
