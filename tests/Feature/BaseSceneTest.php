<?php

namespace Tests\Feature;

use OGame\Enums\Climate;
use OGame\Factories\PlanetServiceFactory;
use OGame\Models\Planet;
use OGame\Services\BaseSceneService;
use OGame\Services\ClimateService;
use OGame\Services\PlanetService;
use Tests\IsolatedAccountTestCase;

/**
 * Test the artwork of the base on the Industry and Harbor screens.
 */
class BaseSceneTest extends IsolatedAccountTestCase
{
    /**
     * Every scene in the config must have all its images, or players would see broken layers.
     */
    public function testAllConfiguredScenesHaveTheirImages(): void
    {
        foreach (Climate::cases() as $climate) {
            $scenes = config("climate.scenes.{$climate->value}");
            $this->assertGreaterThanOrEqual(1, $scenes);

            foreach (range(1, $scenes) as $scene) {
                $this->assertFileExists(public_path("img/bases/{$climate->value}/{$scene}/thumb.webp"));

                foreach (BaseSceneService::LAYERS as $page => $buildings) {
                    $layers = json_decode((string)file_get_contents(public_path("img/bases/{$climate->value}/{$scene}/{$page}/layers.json")), true)['layers'];
                    $this->assertEqualsCanonicalizing($buildings, array_keys($layers));

                    foreach (['background', ...$buildings] as $image) {
                        $this->assertFileExists(public_path("img/bases/{$climate->value}/{$scene}/{$page}/{$image}.webp"));
                    }
                }
            }
        }
    }

    /**
     * Every building must have a place where it can be selected, also before it is constructed.
     */
    public function testAllBuildingsHaveAMarker(): void
    {
        foreach (BaseSceneService::LAYERS as $page => $buildings) {
            $this->assertEmpty(array_diff($buildings, array_keys(config("base-scene.{$page}"))));
        }
    }

    /**
     * Only constructed buildings appear, each on its own screen.
     */
    public function testBuildingsAppearOnceConstructed(): void
    {
        $this->planetSetObjectLevel('metal_mine', 0);
        $this->planetSetObjectLevel('shipyard', 0);
        $scenes = $this->interfaceState($this->get('/overview'))['scenes'];
        $this->assertNotContains('metal_mine', array_column($scenes['industry']['layers'], 'object'));
        $this->assertNotContains('shipyard', array_column($scenes['harbor']['layers'], 'object'));

        $this->planetSetObjectLevel('metal_mine', 1);
        $this->planetSetObjectLevel('shipyard', 3);
        $directory = '/img/bases/' . $this->planetService->getClimate()->value . '/1';
        $scenes = $this->interfaceState($this->get('/overview'))['scenes'];
        $this->assertContains("{$directory}/resources/metal_mine.webp", array_column($scenes['industry']['layers'], 'image'));
        $this->assertNotContains('shipyard', array_column($scenes['industry']['layers'], 'object'));
        $this->assertContains("{$directory}/facilities/shipyard.webp", array_column($scenes['harbor']['layers'], 'image'));
        $this->assertNotContains('metal_mine', array_column($scenes['harbor']['layers'], 'object'));
    }

    /**
     * Each kind of defense appears with its first unit, and leaves when none are left.
     */
    public function testDefensesAppearOnceBuilt(): void
    {
        $defenses = fn (): array => array_column($this->interfaceState($this->get('/overview'))['scenes']['defenses']['layers'], 'object');
        $this->assertSame([], $defenses());

        $this->planetAddUnit('rocket_launcher', 5);
        $this->planetAddUnit('gauss_cannon', 1);
        $this->assertSame(['gauss_cannon', 'rocket_launcher'], $defenses());

        $this->planetService->reloadPlanet();
        $this->planetService->removeUnit('gauss_cannon', 1);
        $this->assertSame(['rocket_launcher'], $defenses());
    }

    /**
     * The scene follows the climate of the continent.
     */
    public function testSceneFollowsClimate(): void
    {
        foreach (Climate::cases() as $climate) {
            $this->moveBaseTo($climate);

            $scenes = $this->interfaceState($this->get('/overview'))['scenes'];
            $this->assertSame("/img/bases/{$climate->value}/1/resources/background.webp", $scenes['industry']['background']);
            $this->assertSame("/img/bases/{$climate->value}/1/facilities/background.webp", $scenes['harbor']['background']);
            $this->assertSame("/img/bases/{$climate->value}/1/defenses/background.webp", $scenes['defenses']['background']);
        }
    }

    /**
     * Adding scenes only affects new bases.
     */
    public function testExistingBaseKeepsItsScene(): void
    {
        $scenes = resolve(BaseSceneService::class);
        $climate = $this->planetService->getClimate();
        config(["climate.scenes.{$climate->value}" => 3]);

        $this->assertStringContainsString("/{$climate->value}/1/", $scenes->thumbnail($this->planetService));

        Planet::whereKey($this->planetService->getPlanetId())->update(['scene' => 3]);
        $this->assertStringContainsString("/{$climate->value}/3/", $scenes->thumbnail($this->freshBase()));

        // A scene that is no longer available falls back to the first one.
        config(["climate.scenes.{$climate->value}" => 2]);
        $this->assertStringContainsString("/{$climate->value}/1/", $scenes->thumbnail($this->freshBase()));
    }

    /**
     * New bases can get any of the scenes of their climate.
     */
    public function testNewBasePicksAnAvailableScene(): void
    {
        config(['climate.scenes.arid' => 3]);

        $picked = [];
        for ($i = 0; $i < 200; $i++) {
            $picked[] = resolve(BaseSceneService::class)->pick(Climate::Arid);
        }

        $this->assertEqualsCanonicalizing([1, 2, 3], array_values(array_unique($picked)));
    }

    private function moveBaseTo(Climate $climate): void
    {
        $galaxy = resolve(ClimateService::class)->continentsWith($climate)[0];
        Planet::whereKey($this->planetService->getPlanetId())->update(['galaxy' => $galaxy]);
        $this->planetService->reloadPlanet();
    }

    private function freshBase(): PlanetService
    {
        return resolve(PlanetServiceFactory::class)->make($this->planetService->getPlanetId(), true) ?? $this->planetService;
    }
}
