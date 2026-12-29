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
 * Test the artwork of the base on the Resources and Facilities pages.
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
                foreach (BaseSceneService::LAYERS as $page => $buildings) {
                    foreach (['background', ...$buildings] as $image) {
                        $this->assertFileExists(public_path("img/bases/{$climate->value}/{$scene}/{$page}/{$image}.webp"));
                    }
                }
            }
        }
    }

    /**
     * Only constructed buildings appear, each on its own page.
     */
    public function testBuildingsAppearOnceConstructed(): void
    {
        $directory = '/img/bases/' . $this->planetService->getClimate()->value . '/1';
        $this->planetSetObjectLevel('metal_mine', 0);
        $this->planetSetObjectLevel('shipyard', 0);

        $this->get('/resources')->assertStatus(200)
            ->assertSee("{$directory}/resources/background.webp")
            ->assertDontSee("{$directory}/resources/metal_mine.webp");
        $this->get('/facilities')->assertStatus(200)
            ->assertSee("{$directory}/facilities/background.webp")
            ->assertDontSee("{$directory}/facilities/shipyard.webp");

        $this->planetSetObjectLevel('metal_mine', 1);
        $this->planetSetObjectLevel('shipyard', 3);

        $this->get('/resources')->assertStatus(200)
            ->assertSee("{$directory}/resources/metal_mine.webp")
            ->assertDontSee('shipyard.webp');
        $this->get('/facilities')->assertStatus(200)
            ->assertSee("{$directory}/facilities/shipyard.webp")
            ->assertDontSee('metal_mine.webp');
    }

    /**
     * The scene follows the climate of the continent.
     */
    public function testSceneFollowsClimate(): void
    {
        foreach (Climate::cases() as $climate) {
            $this->moveBaseTo($climate);

            $this->get('/resources')->assertStatus(200)->assertSee("/img/bases/{$climate->value}/1/resources/background.webp");
            $this->get('/facilities')->assertStatus(200)->assertSee("/img/bases/{$climate->value}/1/facilities/background.webp");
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

        $this->assertStringContainsString("/{$climate->value}/1/", $scenes->images($this->planetService, 'resources')[0]);

        Planet::whereKey($this->planetService->getPlanetId())->update(['scene' => 3]);
        $this->assertStringContainsString("/{$climate->value}/3/", $scenes->images($this->freshBase(), 'resources')[0]);

        // A scene that is no longer available falls back to the first one.
        config(["climate.scenes.{$climate->value}" => 2]);
        $this->assertStringContainsString("/{$climate->value}/1/", $scenes->images($this->freshBase(), 'resources')[0]);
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
