<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use OGame\Models\Alliance;
use OGame\Models\Planet;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * Looking for players, bases and alliances.
 */
class SearchTest extends IsolatedAccountTestCase
{
    public function testPlayers(): void
    {
        $name = $this->unique();
        User::findOrFail($this->currentUserId)->forceFill(['username' => $name])->save();

        $this->search(substr($name, 2), 'players')->assertJsonPath('found.0.id', $this->currentUserId)->assertJsonCount(1, 'found');
    }

    /**
     * Bases come with their commander.
     */
    public function testBases(): void
    {
        $name = $this->unique();
        Planet::findOrFail($this->planetService->getPlanetId())->forceFill(['name' => $name])->save();

        $this->search($name, 'bases')
            ->assertJsonCount(1, 'found')
            ->assertJsonPath('found.0.name', $name)
            ->assertJsonPath('found.0.coordinates', $this->planetService->getPlanetCoordinates()->asString())
            ->assertJsonPath('found.0.commander.id', $this->currentUserId);
    }

    /**
     * Alliances are found by their tag as well.
     */
    public function testAlliances(): void
    {
        $tag = substr($this->unique(), -8);
        $alliance = Alliance::create(['alliance_tag' => $tag, 'alliance_name' => 'Fleet of ' . $tag, 'founder_user_id' => $this->currentUserId]);

        $this->search($tag, 'alliances')->assertJsonCount(1, 'found')->assertJsonPath('found.0.id', $alliance->id);
    }

    /**
     * The signs of the database are only signs, and short texts are refused.
     */
    public function testSigns(): void
    {
        $this->search('%%', 'players')->assertJsonCount(0, 'found');
        $this->getJson('/ajax/search?text=a&in=players')->assertUnprocessable();
        $this->getJson('/ajax/search?text=abc&in=fleets')->assertUnprocessable();
    }

    private function search(string $text, string $in): TestResponse
    {
        return $this->getJson('/ajax/search?' . http_build_query(['text' => $text, 'in' => $in]))->assertOk();
    }

    private function unique(): string
    {
        return 'Srch' . bin2hex(random_bytes(6));
    }
}
