<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use OGame\Enums\CharacterClass;
use OGame\Models\FleetMission;
use OGame\Models\User;
use OGame\Services\CharacterClassService;
use Tests\IsolatedAccountTestCase;

/**
 * Test the screens where a commander spends Influence: the class, the officers and the shop.
 */
class StaffTest extends IsolatedAccountTestCase
{
    /**
     * Test that every address opens its own part of the screen, with everything it shows.
     */
    public function testScreens(): void
    {
        foreach (['/characterclass' => 'classes', '/premium' => 'officers', '/shop' => 'shop'] as $path => $screen) {
            $response = $this->get($path)->assertStatus(200)->assertSee('data-screen="' . $screen . '"', false);
            $staff = $this->interfaceState($response)['staff'];

            $this->assertSame(['miner', 'warrior', 'explorer'], array_column($staff['classes'], 'key'));
            $this->assertSame(['commander', 'admiral', 'engineer', 'geologist', 'technocrat'], array_column($staff['officers'], 'key'));
            $this->assertSame([700, 2500, 7000], array_column($staff['items'][0]['qualities'], 'price'));

            foreach ([...$staff['classes'], ...$staff['officers']] as $entry) {
                $this->assertNotEmpty($entry['strengths'], $entry['key']);
            }
            $images = [
                ...array_map(fn (string $key): string => "classes/{$key}", array_column($staff['classes'], 'key')),
                ...array_map(fn (string $key): string => "staff/{$key}", array_column($staff['officers'], 'key')),
                ...array_map(fn (array $class): string => "objects/{$class['ship']['object']}", $staff['classes']),
                ...array_map(fn (array $item): string => "items/{$item['key']}-gold", $staff['items']),
            ];
            foreach ($images as $image) {
                $this->assertFileExists(public_path("img/interface/{$image}.webp"));
            }
        }
    }

    /**
     * Test that the first class is free, and that the next one has to be paid.
     */
    public function testChoosingAClass(): void
    {
        $this->user(['character_class' => null, 'character_class_free_used' => false, 'dark_matter' => 600000]);
        $this->assertSame([null, 0, 500000], $this->classState());

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])->assertJson(['status' => 'success']);
        $this->assertSame([CharacterClass::GENERAL->value, 500000, 500000], $this->classState());

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::COLLECTOR->value])->assertJson(['status' => 'success']);
        $this->assertSame(CharacterClass::COLLECTOR->value, $this->classState()[0]);
        $this->assertSame(100000, (int)User::findOrFail($this->currentUserId)->dark_matter);

        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])
            ->assertStatus(400)
            ->assertJson(['message' => __('t_interface.staff.too_expensive')]);

        $this->postJson('/characterclass/deselect')->assertJson(['status' => 'success']);
        $this->assertNull($this->classState()[0]);
    }

    /**
     * Test that the class cannot change while fleets are away.
     */
    public function testFleetsHaveToBeHome(): void
    {
        $this->user(['character_class' => null, 'character_class_free_used' => false]);
        $this->assertFalse($this->staff()['fleetsAway']);

        $mission = new FleetMission();
        $mission->user_id = $this->currentUserId;
        $mission->planet_id_from = $this->planetService->getPlanetId();
        $mission->mission_type = 3;
        $mission->time_departure = (int)now()->timestamp;
        $mission->time_arrival = (int)now()->addHour()->timestamp;
        $mission->type_from = 1;
        $mission->type_to = 1;
        $mission->save();

        $this->assertTrue(resolve(CharacterClassService::class)->hasActiveFleetMissions(User::findOrFail($this->currentUserId)));
        $this->assertTrue($this->staff()['fleetsAway']);
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])
            ->assertStatus(400)
            ->assertJson(['message' => __('t_interface.staff.fleets_away')]);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function user(array $values): void
    {
        User::findOrFail($this->currentUserId)->forceFill($values)->save();
        Auth::setUser(User::findOrFail($this->currentUserId));
    }

    /**
     * @return array<string, mixed>
     */
    private function staff(): array
    {
        return $this->get('/ajax/interface?page=staff')->assertStatus(200)->json('staff');
    }

    /**
     * @return array{int|null, int, int}
     */
    private function classState(): array
    {
        $staff = $this->staff();

        return [$staff['class'], $staff['cost'], $staff['nextCost']];
    }
}
