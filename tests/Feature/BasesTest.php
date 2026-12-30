<?php

namespace Tests\Feature;

use OGame\Enums\Officer;
use OGame\Models\Resources;
use OGame\Services\ObjectService;
use Tests\MoonTestCase;
use Tests\Traits\HiresOfficers;

/**
 * Test the table with all bases side by side that the Chief of Staff keeps.
 */
class BasesTest extends MoonTestCase
{
    use HiresOfficers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->get('/overview?cp=' . $this->planetService->getPlanetId())->assertStatus(200);
    }

    /**
     * Test that the table is only for commanders with a Chief of Staff.
     */
    public function testNeedsChiefOfStaff(): void
    {
        $response = $this->get('/bases')->assertStatus(200);
        $this->assertNull($this->interfaceState($response)['table']);

        $this->hireOfficers(Officer::Commander);

        $response = $this->get('/bases')->assertStatus(200);
        $this->assertNotNull($this->interfaceState($response)['table']);
    }

    /**
     * Test that every base and outpost has its own column with its own figures.
     */
    public function testShowsEveryBase(): void
    {
        $this->hireOfficers(Officer::Commander);
        $this->planetSetObjectLevel('metal_mine', 7);
        $this->planetAddUnit('light_fighter', 12);
        $this->moonService->setObjectLevel($this->objectId('lunar_base'), 2, true);

        $table = $this->table();
        $ids = array_column($table['bases'], 'id');
        $base = $table['bases'][array_search($this->planetService->getPlanetId(), $ids, true)];
        $second = $table['bases'][array_search($this->secondPlanetService?->getPlanetId(), $ids, true)];
        $outpost = $table['bases'][array_search($this->moonService->getPlanetId(), $ids, true)];

        $this->assertTrue($base['current']);
        $this->assertSame(7, $base['objects']['metal_mine']['level']);
        $this->assertSame(12, $base['objects']['light_fighter']['amount']);
        $this->assertFalse($second['current']);
        $this->assertSame(0, $second['objects']['light_fighter']['amount']);

        // An outpost has other buildings than a base.
        $this->assertTrue($outpost['outpost']);
        $this->assertSame(2, $outpost['objects']['lunar_base']['level']);
        $this->assertArrayNotHasKey('metal_mine', $outpost['objects']);
        $this->assertArrayNotHasKey('lunar_base', $base['objects']);
        $this->assertContains('lunar_base', array_column($table['rows']['harbor'], 'object'));
    }

    /**
     * Test that the table tells what is under construction and what can be ordered at every base, not only at the current one.
     */
    public function testShowsOrders(): void
    {
        $this->hireOfficers(Officer::Commander);
        $id = $this->planetService->getPlanetId();
        $find = fn (): array => array_column($this->table()['bases'], null, 'id')[$id]['objects']['metal_mine'];

        $this->assertSame(0, $find()['target']);

        $this->planetAddResources(new Resources(5000, 5000));
        $this->assertTrue($find()['can']);

        $this->addResourceBuildRequest('metal_mine');
        // The order still shows from another base.
        $this->get('/bases?cp=' . $this->secondPlanetService?->getPlanetId())->assertStatus(200);

        $this->assertSame(1, $find()['target']);
        $orders = array_column($this->table()['bases'], null, 'id')[$id]['orders'];
        $this->assertSame('metal_mine', $orders['build']['object']);
    }

    /**
     * Test that the table is kept up to date without loading the page again.
     */
    public function testRefresh(): void
    {
        $this->hireOfficers(Officer::Commander);

        $this->get('/ajax/interface?page=bases')
            ->assertStatus(200)
            ->assertJsonStructure(['resources', 'table' => ['rows' => ['industry', 'harbor', 'defenses', 'fleet'], 'bases' => [['name', 'resources', 'plots', 'orders', 'objects']]]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function table(): array
    {
        return $this->interfaceState($this->get('/bases')->assertStatus(200))['table'];
    }

    private function objectId(string $machineName): int
    {
        return ObjectService::getObjectByMachineName($machineName)->id;
    }
}
