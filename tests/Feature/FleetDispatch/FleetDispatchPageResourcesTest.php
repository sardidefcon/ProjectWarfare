<?php

namespace Tests\Feature\FleetDispatch;

use Illuminate\Support\Facades\DB;
use Tests\FleetDispatchTestCase;

/**
 * Test that the fleet dispatch page embeds floored planet resources into JS.
 * This covers the #1131 send-all bug: getRounded() rounds up, so JS is told
 * more metal/crystal/deuterium than exists and max-cargo send fails.
 */
class FleetDispatchPageResourcesTest extends FleetDispatchTestCase
{
    protected int $missionType = 3;
    protected string $missionName = 'Transport';

    /**
     * No extra buildings or ships are required to render the fleet page.
     */
    protected function basicSetup(): void
    {
    }

    /**
     * Fractional planet resources reach the interface as they are, so that it never offers more than exists.
     *
     * Rounding would turn 4999.58 / 4999.59 / 9990.7 into 5000 / 5000 / 9991.
     */
    public function testFleetPageHandsOverExactPlanetResources(): void
    {
        DB::table('planets')->where('id', $this->planetService->getPlanetId())->update([
            'metal' => 4999.58,
            'crystal' => 4999.59,
            'deuterium' => 9990.7,
        ]);
        $this->planetService->reloadPlanet();

        $response = $this->get('/fleet');
        $response->assertStatus(200);

        $this->assertEqualsWithDelta([4999.58, 4999.59, 9990.7], $this->interfaceState($response)['resources']['stock'], 0.001);
    }
}
