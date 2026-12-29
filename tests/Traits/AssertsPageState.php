<?php

namespace Tests\Traits;

use Illuminate\Testing\TestResponse;
use OGame\Models\Resources;

/**
 * Page-level assertions over the state in the ingame pages (object levels, resources,
 * build/research queue contents and requirement warnings).
 *
 * @method never fail(string $message = '')
 * @method void assertEquals(mixed $expected, mixed $actual, string $message = '')
 * @method void assertTrue(mixed $condition, string $message = '')
 */
trait AssertsPageState
{
    /**
     * The state that the page hands to the interface, which draws everything from it.
     *
     * @return array<string, mixed>
     */
    protected function interfaceState(TestResponse $response): array
    {
        return $this->pageData($response, 'sc-state');
    }

    /**
     * Texts, menu and addresses that the page hands to the interface.
     *
     * @return array<string, mixed>
     */
    protected function interfaceSetup(TestResponse $response): array
    {
        return $this->pageData($response, 'sc-interface');
    }

    /**
     * @return array<string, mixed>
     */
    private function pageData(TestResponse $response, string $id): array
    {
        $response->assertStatus(200);

        if (preg_match('/<script type="application\/json" id="' . $id . '">(.*?)<\/script>/s', $response->getContent() ?: '', $matches) !== 1) {
            $this->fail("The page does not contain {$id}.");
        }

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Find an object in the queues shown on the page.
     *
     * @return array<string, mixed>|null
     */
    protected function queuedOnPage(TestResponse $response, string $machineName, int|null $level = null): array|null
    {
        foreach ($this->interfaceState($response)['queues'] as $queue) {
            foreach ($queue as $item) {
                if ($item['object'] === $machineName && ($level === null || ($item['level'] ?? null) === $level)) {
                    return $item;
                }
            }
        }

        return null;
    }

    /**
     * Assert that the object level is as expected on the page.
     */
    protected function assertObjectLevelOnPage(TestResponse $response, string $machineName, int $expectedLevel, string $errorMessage = ''): void
    {
        $object = $this->interfaceState($response)['objects'][$machineName] ?? null;
        if ($object === null) {
            $this->fail('No matching level found on page for object ' . $machineName);
        }

        $actualLevel = $object['level'] ?? $object['amount'];
        $this->assertEquals($expectedLevel, $actualLevel, $errorMessage !== '' ? $errorMessage : $object['name'] . ' is at level (' . $actualLevel . ') while it is expected to be at level (' . $expectedLevel . ').');
    }

    /**
     * Assert that the resources are as expected on the page.
     */
    protected function assertResourcesOnPage(TestResponse $response, Resources $resources): void
    {
        $state = $this->interfaceState($response)['resources'];
        $shown = ['metal' => $state['stock'][0], 'crystal' => $state['stock'][1], 'deuterium' => $state['stock'][2], 'energy' => $state['energy']['free']];

        foreach ($shown as $resource => $amount) {
            if ($resources->{$resource}->get() > 0) {
                $this->assertEquals(floor($resources->{$resource}->get()), floor($amount), 'Resource ' . $resource . ' is not at ' . $resources->{$resource}->getFormattedLong() . '.');
            }
        }
    }

    protected function assertObjectInQueue(TestResponse $response, string $machineName, int $level, string $errorMessage = ''): void
    {
        $this->assertTrue($this->queuedOnPage($response, $machineName, $level) !== null, $errorMessage !== '' ? $errorMessage : 'Object ' . $machineName . ' level ' . $level . ' is not in the queue.');
    }

    protected function assertObjectNotInQueue(TestResponse $response, string $machineName, string $errorMessage = ''): void
    {
        $this->assertTrue($this->queuedOnPage($response, $machineName) === null, $errorMessage !== '' ? $errorMessage : 'Object ' . $machineName . ' is in the queue.');
    }

    protected function assertEmptyBuildingQueue(TestResponse $response, string $errorMessage = ''): void
    {
        $this->assertEquals([], $this->interfaceState($response)['queues']['build'], $errorMessage !== '' ? $errorMessage : 'Building queue is not empty.');
    }

    protected function assertEmptyResearchQueue(TestResponse $response, string $errorMessage = ''): void
    {
        $this->assertEquals([], $this->interfaceState($response)['queues']['research'], $errorMessage !== '' ? $errorMessage : 'Research queue is not empty.');
    }

    protected function assertRequirementsNotMet(TestResponse $response, string $machineName, string $errorMessage = ''): void
    {
        $object = $this->interfaceState($response)['objects'][$machineName] ?? null;
        $this->assertTrue($object !== null && $object['ready'] === false, $errorMessage !== '' ? $errorMessage : 'Requirements are met.');
    }
}
