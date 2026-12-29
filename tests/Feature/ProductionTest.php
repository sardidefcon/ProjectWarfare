<?php

namespace Tests\Feature;

use OGame\Services\ObjectService;
use Tests\IsolatedAccountTestCase;

/**
 * The production page and how hard each plant works.
 */
class ProductionTest extends IsolatedAccountTestCase
{
    /**
     * A plant that works less produces less and needs less electricity.
     */
    public function testOutput(): void
    {
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 15);

        $full = $this->plant('metal_mine');
        $this->assertSame(10, $full['level']);
        $this->assertSame(100, $full['percentage']);
        $this->assertGreaterThan(0, $full['amounts'][0]);
        $this->assertLessThan(0, $full['amounts'][3]);

        $this->postJson('/resources/settings', ['id' => $full['id'], 'percentage' => 50])->assertOk()->assertJsonPath('success', true);

        $half = $this->plant('metal_mine');
        $this->assertSame(50, $half['percentage']);
        $this->assertLessThan($full['amounts'][0], $half['amounts'][0]);
        $this->assertGreaterThan($full['amounts'][3], $half['amounts'][3]);
    }

    /**
     * Only plants have an output, and it goes in steps of ten up to the maximum.
     */
    public function testWrongOutputs(): void
    {
        $this->planetSetObjectLevel('metal_mine', 10);
        $mine = $this->plant('metal_mine')['id'];

        $this->postJson('/resources/settings', ['id' => $mine, 'percentage' => 55])->assertUnprocessable();
        $this->postJson('/resources/settings', ['id' => $mine, 'percentage' => 200])->assertJsonPath('success', false);
        $this->postJson('/resources/settings', ['id' => $mine, 'percentage' => -10])->assertJsonPath('success', false);
        $this->postJson('/resources/settings', ['id' => ObjectService::getObjectByMachineName('shipyard')->id, 'percentage' => 50])
            ->assertJsonPath('success', false);

        $this->assertSame(100, $this->plant('metal_mine')['percentage']);
    }

    /**
     * @return array<string, mixed>
     */
    private function plant(string $object): array
    {
        $plants = $this->interfaceState($this->get('/resources/settings')->assertOk())['production']['plants'];

        return array_column($plants, null, 'object')[$object];
    }
}
