<?php

namespace OGame\Services;

use OGame\Enums\Climate;

/**
 * Artwork of a base: a background for its climate with one transparent layer on top for each
 * building that has been constructed.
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
     * Everything needed to draw a page of the given base: the background, a layer for each
     * constructed building and the place where each building can be selected.
     *
     * Boxes are [x, y, width, height] in the pixels of the background. Those of the layers start
     * at their top left corner, those of the markers are centered.
     *
     * @param key-of<self::LAYERS> $page
     * @return array{background: string, layers: array<int, array{object: string, image: string, box: array<int, int>}>, markers: array<string, array<int, int>>}
     */
    public function scene(PlanetService $planet, string $page): array
    {
        $directory = $this->directory($planet) . "/{$page}";
        $boxes = json_decode((string)file_get_contents(public_path("{$directory}/layers.json")), true)['layers'];

        $layers = [];
        foreach (self::LAYERS[$page] as $building) {
            if ($planet->getObjectLevel($building) > 0) {
                $layers[] = ['object' => $building, 'image' => "{$directory}/{$building}.webp", 'box' => $boxes[$building]];
            }
        }

        return [
            'background' => "{$directory}/background.webp",
            'layers' => $layers,
            'markers' => config("base-scene.{$page}"),
        ];
    }

    /**
     * The line of defense, which has no layers: its painting already shows everything.
     *
     * @return array{background: string, layers: array{}, markers: array<string, array<int, int>>}
     */
    public function defenses(PlanetService $planet): array
    {
        return [
            'background' => $this->directory($planet) . '/defenses/background.webp',
            'layers' => [],
            'markers' => config('base-scene.defenses'),
        ];
    }

    /**
     * Small picture of the base for lists.
     */
    public function thumbnail(PlanetService $planet): string
    {
        return $this->directory($planet) . '/thumb.webp';
    }

    private function directory(PlanetService $planet): string
    {
        $climate = $planet->getClimate();

        // Fall back to the first scene if the stored one is no longer available.
        $scene = $planet->getScene() <= $this->count($climate) ? $planet->getScene() : 1;

        return "/img/bases/{$climate->value}/{$scene}";
    }

    /**
     * Number of scenes available for a climate.
     */
    private function count(Climate $climate): int
    {
        return (int)config("climate.scenes.{$climate->value}");
    }
}
