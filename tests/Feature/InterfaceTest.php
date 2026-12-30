<?php

namespace Tests\Feature;

use OGame\Enums\Officer;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use Tests\IsolatedAccountTestCase;

/**
 * Test the data that the interface draws the game from.
 */
class InterfaceTest extends IsolatedAccountTestCase
{
    /**
     * All screens of the base share a page and only differ in what they open.
     */
    public function testBaseScreens(): void
    {
        $screens = ['overview' => 'industry', 'resources' => 'industry', 'facilities' => 'harbor', 'defense' => 'defenses', 'shipyard' => 'arsenal', 'research' => 'research'];
        foreach ($screens as $path => $screen) {
            $response = $this->get("/{$path}")->assertStatus(200)->assertSee('data-screen="' . $screen . '"', false);
            $this->assertArrayHasKey('objects', $this->interfaceState($response));
        }
    }

    /**
     * Everything that can be built on a planet can be reached from the interface.
     */
    public function testAllObjectsAreOffered(): void
    {
        $expected = [];
        foreach (ObjectService::getObjects() as $object) {
            if (ObjectService::objectValidPlanetType($object->machine_name, $this->currentPlanet())) {
                $expected[] = $object->machine_name;
            }
        }

        $this->assertEqualsCanonicalizing($expected, array_keys($this->interfaceState($this->get('/overview'))['objects']));
    }

    /**
     * After an order the interface asks for the new state without loading the page again.
     */
    public function testStateFollowsOrders(): void
    {
        $this->getJson('/ajax/interface')->assertOk()->assertJsonPath('queues.build', [])->assertJsonMissingPath('objects');

        $this->addResourceBuildRequest('metal_mine');

        $this->getJson('/ajax/interface?page=base')->assertOk()
            ->assertJsonPath('queues.build.0.object', 'metal_mine')
            ->assertJsonPath('queues.build.0.active', true)
            ->assertJsonPath('objects.metal_mine.level', 0)
            // The next order would be for the level after the one in the queue.
            ->assertJsonPath('objects.metal_mine.target', 2);
    }

    /**
     * The research in progress comes first and the next order continues after the last one waiting.
     */
    public function testResearchQueueOrder(): void
    {
        $this->hireOfficers(Officer::Commander);
        $this->planetAddResources(new Resources(0, 10000, 10000, 0));
        $this->planetSetObjectLevel('research_lab', 1);
        for ($i = 0; $i < 3; $i++) {
            $this->addResearchBuildRequest('energy_technology');
        }

        $state = $this->interfaceState($this->get('/research'));
        $this->assertSame([1, 2, 3], array_column($state['queues']['research'], 'level'));
        $this->assertSame([true, false, false], array_column($state['queues']['research'], 'active'));
        $this->assertSame(4, $state['objects']['energy_technology']['target']);
    }

    /**
     * The price and time shown are the ones that the order will have.
     */
    public function testPriceAndTimeMatchTheOrder(): void
    {
        $this->planetAddResources(new Resources(10000, 10000, 10000, 0));
        $before = $this->interfaceState($this->get('/resources'));
        $offer = $before['objects']['crystal_mine'];

        $this->addResourceBuildRequest('crystal_mine');

        $after = $this->interfaceState($this->get('/resources'));
        $this->assertEqualsWithDelta($before['resources']['stock'][0] - $offer['price'][0], $after['resources']['stock'][0], 1);
        $this->assertEqualsWithDelta($before['resources']['stock'][1] - $offer['price'][1], $after['resources']['stock'][1], 1);
        $this->assertEquals($offer['time'], $after['queues']['build'][0]['duration']);
    }

    /**
     * The interface knows what is missing for an object.
     */
    public function testRequirements(): void
    {
        $this->planetSetObjectLevel('robot_factory', 1);

        $shipyard = $this->interfaceState($this->get('/facilities'))['objects']['shipyard'];
        $this->assertFalse($shipyard['ready']);
        $this->assertSame(['robot_factory', 2, 1], [$shipyard['requires'][0]['object'], $shipyard['requires'][0]['level'], $shipyard['requires'][0]['current']]);

        $this->planetSetObjectLevel('robot_factory', 2);
        $this->assertTrue($this->interfaceState($this->get('/facilities'))['objects']['shipyard']['ready']);
    }

    /**
     * Shield domes and missiles have a limit besides their price.
     */
    public function testBuildLimit(): void
    {
        $planet = $this->currentPlanet();
        $this->assertNull(ObjectService::getObjectBuildLimit('rocket_launcher', $planet));
        $this->assertSame(1, ObjectService::getObjectBuildLimit('small_shield_dome', $planet));
        $this->assertSame(0, ObjectService::getObjectBuildLimit('anti_ballistic_missile', $planet));

        $this->planetSetObjectLevel('missile_silo', 1);
        $this->planetAddUnit('small_shield_dome', 1);
        $this->planetAddUnit('anti_ballistic_missile', 3);

        $planet = $this->currentPlanet();
        $this->assertSame(0, ObjectService::getObjectBuildLimit('small_shield_dome', $planet));
        $this->assertSame(7, ObjectService::getObjectBuildLimit('anti_ballistic_missile', $planet));
        $this->assertSame(3, ObjectService::getObjectBuildLimit('interplanetary_missile', $planet));
    }

    /**
     * Every page marks the main screen it belongs to, and the menu leads to the ones without room on phones.
     */
    public function testNavigation(): void
    {
        foreach (['/research' => 'base', '/galaxy' => 'map', '/fleet' => 'fleet', '/market' => 'market', '/merchant' => 'market', '/shop' => 'market', '/premium' => 'market', '/messages' => 'reports', '/chat' => 'reports', '/buddies' => 'reports', '/alliance' => 'alliance'] as $path => $tab) {
            $this->get($path)->assertStatus(200)->assertSee('data-tab="' . $tab . '"', false);
        }

        $addresses = array_column(array_merge(...array_column($this->interfaceSetup($this->get('/overview'))['menu'], 'items')), 'url');
        foreach (['market.index', 'alliance.index', 'messages.index', 'chat.index', 'buddies.index', 'highscore.index', 'rewards.index', 'shop.index', 'premium.index'] as $route) {
            $this->assertContains(route($route), $addresses);
        }
    }

    /**
     * The top bar shows all officers, and until when the hired ones work.
     */
    public function testOfficersInTheTopBar(): void
    {
        $this->hireOfficers(Officer::Engineer);

        $officers = array_column($this->interfaceState($this->get('/overview'))['player']['officers'], null, 'key');

        $this->assertCount(5, $officers);
        $this->assertGreaterThan(now()->timestamp, $officers['engineer']['until']);
        $this->assertNull($officers['commander']['until']);
    }

    private function currentPlanet(): PlanetService
    {
        $this->planetService->reloadPlanet();

        return $this->planetService;
    }

    /**
     * The fleet screen knows every ship that can leave the port, and no others.
     */
    public function testFleetScreen(): void
    {
        $this->planetAddUnit('small_cargo', 7);

        $port = $this->interfaceState($this->get('/fleet')->assertOk()->assertSee('data-page="fleet"', false))['port'];
        $ships = array_column($port['ships'], null, 'object');
        $this->assertSame(7, $ships['small_cargo']['amount']);
        $this->assertArrayNotHasKey('solar_satellite', $ships);

        // The same after an order, without loading the page again.
        $this->getJson('/ajax/interface?page=fleet')->assertOk()->assertJsonPath('port.ships', $port['ships']);
    }

    /**
     * The map opens at the region of the base, or at the one in the address.
     */
    public function testMapScreen(): void
    {
        $here = $this->currentPlanet()->getPlanetCoordinates();
        $state = $this->interfaceState($this->get('/galaxy')->assertOk()->assertSee('data-page="map"', false));
        $this->assertSame([$here->galaxy, $here->system], [$state['region']['galaxy'], $state['region']['system']]);

        $own = array_column($state['world']['continents'], 'bases', 'number')[$here->galaxy];
        $this->assertContains(['name' => $this->currentPlanet()->getPlanetName(), 'region' => $here->system, 'location' => $here->position], $own);

        $region = $this->interfaceState($this->get('/galaxy?galaxy=2&system=3'))['region'];
        $this->assertSame([2, 3], [$region['galaxy'], $region['system']]);
    }

    /**
     * Players on vacation see the world, but not its regions.
     */
    public function testMapDuringVacation(): void
    {
        User::whereKey($this->currentUserId)->update(['vacation_mode' => true]);

        $state = $this->interfaceState($this->get('/galaxy')->assertOk());
        $this->assertNull($state['region']);
        $this->assertNotEmpty($state['world']['continents']);
    }

    /**
     * Every mission has a name in the interface.
     */
    public function testMissionNames(): void
    {
        $missions = $this->interfaceSetup($this->get('/fleet'))['text']['missions'];
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 15], array_keys($missions));
        foreach ($missions as $name) {
            $this->assertStringNotContainsString('t_ingame', $name);
        }
    }
}
