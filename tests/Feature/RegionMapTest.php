<?php

namespace Tests\Feature;

use OGame\Enums\Climate;
use OGame\Factories\PlanetServiceFactory;
use OGame\Models\BuddyRequest;
use OGame\Models\Planet;
use OGame\Models\User;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * Illustrated map of a region.
 */
class RegionMapTest extends IsolatedAccountTestCase
{
    /**
     * Map data of a location in the region of the player's base (or another one).
     *
     * @return array<string, mixed>
     */
    private function location(int $position, int|null $system = null): array
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $response = $this->post('ajax/galaxy', [
            '_token' => csrf_token(),
            'galaxy' => $coordinates->galaxy,
            'system' => $system ?? $coordinates->system,
        ])->assertOk();

        return $response->json('system.map.locations')[$position - 1];
    }

    /**
     * @param array<string, mixed> $location
     * @return array<int, string>
     */
    private function pieces(array $location): array
    {
        return array_map(fn (array $piece): string => basename($piece['src'], '.webp'), $location['pieces']);
    }

    /**
     * Every climate must have a scene with all its images, or players would see a broken map.
     */
    public function testEveryClimateHasACompleteScene(): void
    {
        foreach (Climate::cases() as $climate) {
            $name = config("region.climates.{$climate->value}");
            $scene = config("region.scenes.{$name}");
            $this->assertNotNull($scene);

            $pieces = array_keys($scene['pieces']);
            foreach (['camp', 'developing', 'airfield', ...array_column($scene['plots'], 'complete')] as $piece) {
                $this->assertContains($piece, $pieces);
            }
            foreach (['west', 'east', ...$pieces] as $image) {
                $this->assertFileExists(public_path("img/regions/{$name}/{$image}.webp"));
            }
        }
    }

    public function testStageDependsOnBuildingPlotsInUse(): void
    {
        $position = $this->planetService->getPlanetCoordinates()->position;
        $complete = config('region.scenes.temperate-coast.plots')[$position - 1]['complete'];

        // Of 190 plots, 10% is 19 and 50% is 95.
        Planet::where('id', $this->planetService->getPlanetId())->update(['field_max' => 190, 'metal_mine' => 0]);
        $levels = $this->planetService->getBuildingCount();
        foreach ([[18, 'camp', 'camp'], [19, 'developing', 'developing'], [94, 'developing', 'developing'], [95, 'complete', $complete]] as [$used, $stage, $piece]) {
            $this->planetSetObjectLevel('metal_mine', $used - $levels + $this->planetService->getObjectLevel('metal_mine'));
            $levels = $this->planetService->getBuildingCount();
            $this->assertSame($used, $levels);

            $location = $this->location($position);
            $this->assertSame($stage, $location['stage']);
            $this->assertSame('own', $location['relation']);
            $this->assertSame([$piece], $this->pieces($location));
        }
    }

    public function testAirfieldAppearsWithTheAerospaceCenter(): void
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $moon = Planet::factory()->create([
            'user_id' => $this->currentUserId,
            'galaxy' => $coordinates->galaxy,
            'system' => $coordinates->system,
            'planet' => $coordinates->position,
            'planet_type' => 3,
        ]);
        $this->assertContains('airfield', $this->pieces($this->location($coordinates->position)));

        Planet::where('id', $moon->id)->update(['destroyed' => now()->timestamp]);
        app()->forgetInstance(PlanetServiceFactory::class);
        $this->assertNotContains('airfield', $this->pieces($this->location($coordinates->position)));
    }

    public function testFreeAndForeignLocations(): void
    {
        $coordinates = $this->planetService->getPlanetCoordinates();
        $system = $coordinates->system < 90 ? 97 : 80;
        $neighbour = User::factory()->create();
        Planet::where(['galaxy' => $coordinates->galaxy, 'system' => $system])->delete();
        Planet::factory()->create(['user_id' => $neighbour->id, 'galaxy' => $coordinates->galaxy, 'system' => $system, 'planet' => 4]);

        $free = $this->location(3, $system);
        $this->assertSame('free', $free['stage']);
        $this->assertNull($free['relation']);
        $this->assertSame([], $free['pieces']);

        $this->assertSame('neutral', $this->location(4, $system)['relation']);

        BuddyRequest::create([
            'sender_user_id' => $this->currentUserId,
            'receiver_user_id' => $neighbour->id,
            'status' => BuddyRequest::STATUS_ACCEPTED,
        ]);
        $this->assertSame('ally', $this->location(4, $system)['relation']);
    }

    /**
     * Regions can have more or fewer locations than the landscape has plots.
     */
    public function testMapAdaptsToTheSizeOfTheRegion(): void
    {
        foreach ([8 => 8, 15 => 10] as $locations => $drawn) {
            resolve(SettingsService::class)->set('positions_per_system', $locations);
            $this->post('ajax/galaxy', ['_token' => csrf_token(), 'galaxy' => 1, 'system' => 50])
                ->assertOk()
                ->assertJsonCount($locations, 'system.galaxyContent')
                ->assertJsonCount($drawn, 'system.map.locations');
        }
    }
}
