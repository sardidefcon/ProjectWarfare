<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\PlayerSeason;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\CosmeticService;
use OGame\Services\SeasonService;
use Tests\IsolatedAccountTestCase;

/**
 * The season pass and what players win with it to show to the others.
 */
class SeasonTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['season.starts_at' => Date::now()->toDateString()]);
    }

    /**
     * Test that merits of the missions reach levels, and that the free row can be collected without the pass.
     */
    public function testFreeRow(): void
    {
        $this->merits(1199);
        $this->assertSame([1, 0], [$this->season()['level'], $this->interfaceState($this->get('/resources'))['season']['waiting']]);
        $this->assertSame(['ahead', 'needs_pass'], [$this->season()['levels'][1]['free']['state'], $this->season()['levels'][0]['pass']['state']]);
        $this->collect('free', 2)->assertStatus(400);

        $this->merits(4800);
        $this->assertSame(['waiting', null], [$this->season()['levels'][1]['free']['state'], $this->season()['levels'][0]['free']]);
        $this->collect('pass', 1)->assertStatus(400);
        $this->collect('free', 1)->assertStatus(400);
        $this->collect('free', 2)->assertOk();
        $this->collect('free', 2)->assertStatus(400);
        $this->assertSame('claimed', $this->season()['levels'][1]['free']['state']);

        $before = $this->user()->dark_matter;
        $this->collect('free', 8)->assertOk();
        $this->assertSame($before + 500, $this->user()->dark_matter);
        $items = UserItem::where('user_id', $this->currentUserId)->count();
        $this->collect('free', 4)->assertOk();
        $this->assertSame($items + 1, UserItem::where('user_id', $this->currentUserId)->count());
    }

    /**
     * Test that the pass is bought once with Influence and opens the levels already reached.
     */
    public function testBuyingThePass(): void
    {
        $this->merits(600 * 3);
        $this->user(['dark_matter' => 9999]);
        $this->postJson('/rewards/pass')->assertStatus(400);
        $this->assertSame([9999, false], [$this->user()->dark_matter, $this->season()['bought']]);

        $this->user(['dark_matter' => 20500]);
        $this->postJson('/rewards/pass')->assertOk();
        $this->postJson('/rewards/pass')->assertStatus(400);
        $this->assertSame([10500, true], [$this->user()->dark_matter, $this->season()['bought']]);
        $this->assertSame(['waiting', 'waiting', 'waiting', 'ahead'], array_map(fn (array $row): string => $row['pass']['state'], array_slice($this->season()['levels'], 0, 4)));
        $this->collect('pass', 1)->assertOk();
        $this->assertContains('welder', resolve(CosmeticService::class)->owned($this->currentUserId)['avatar']);
    }

    /**
     * Test that nothing reached is lost after the season, but that the pass is no longer sold.
     */
    public function testEndOfTheSeason(): void
    {
        config(['season.seasons.2' => ['free' => [1 => ['influence' => 1]], 'pass' => [1 => ['influence' => 2]]]]);
        $this->merits(1200);
        $this->user(['dark_matter' => 50000]);
        $this->postJson('/rewards/pass')->assertOk();

        $this->travel(8)->weeks();
        $season = $this->season();
        $this->assertSame([2, 0, false], [$season['number'], $season['level'], $season['bought']]);
        $this->assertCount(3, $season['before']);
        $this->collect('pass', 1)->assertOk();
        $this->assertCount(2, $this->season()['before']);

        // Merits won before the change count for the season in which they were won.
        $service = resolve(SeasonService::class);
        $service->addMerits($this->currentUserId, 600, $service->endOf(1) - 1);
        $service->addMerits($this->currentUserId, 60, $service->endOf(1));
        $this->assertSame([1800, 60], [$service->progress($this->currentUserId, 1)->merits, $service->progress($this->currentUserId, 2)->merits]);

        // After the last one there is nothing to buy.
        $this->travel(8)->weeks();
        $this->assertSame([2, false], [$this->season()['number'], $this->season()['running']]);
        $this->postJson('/rewards/pass')->assertStatus(400);
        $service->addMerits($this->currentUserId, 600, (int)Date::now()->timestamp);
        $this->assertSame(60, $service->progress($this->currentUserId, 2)->merits);
    }

    /**
     * Test that players only wear what they have, and that the others see it.
     */
    public function testLooks(): void
    {
        $this->wear('frame', 'gold')->assertJsonPath('success', false);
        resolve(CosmeticService::class)->give($this->currentUserId, 'frame', 'gold');
        resolve(CosmeticService::class)->give($this->currentUserId, 'title', 'wave_breaker');
        $this->wear('frame', 'gold')->assertOk();
        $this->wear('title', 'wave_breaker')->assertOk();

        // The profile opens on every page: first what they have, and then what they can win.
        $frames = $this->interfaceState($this->get('/resources'))['player']['wardrobe']['frame'];
        $this->assertSame(['gold', 'brass', 'steel', 'tide'], array_column($frames, 'name'));
        $this->assertSame([null, 5, 20, 25], array_column($frames, 'level'));

        $home = $this->planetService->getPlanetCoordinates();
        $rival = User::where('id', '!=', $this->currentUserId)->whereNotNull('planet_current')->firstOrFail();
        // Each request of a real player starts afresh.
        $this->app->forgetInstance(PlayerServiceFactory::class);
        $this->actingAs($rival);
        $rows = $this->postJson('/ajax/galaxy', ['galaxy' => $home->galaxy, 'system' => $home->system])->assertOk()->json('system.galaxyContent');
        $row = array_column($rows, null, 'position')[$home->position];
        $this->assertSame(['commander', 'gold', 'wave_breaker', null, null], array_values($row['player']['look']));

        $this->actingAs($this->user());
        $this->wear('frame', null)->assertOk();
        $this->assertNull($this->user()->frame);
        $this->wear('avatar', null)->assertJsonPath('success', false);
        $this->wear('password', 'x')->assertUnprocessable();
    }

    /**
     * Test that every reward of every season exists, with its picture and its texts.
     */
    public function testRewardsExist(): void
    {
        foreach (config('season.seasons') as $season => $tracks) {
            foreach (array_merge(...array_map(array_values(...), array_values($tracks))) as $reward) {
                $kind = (string)array_key_first($reward);
                $what = $reward[$kind];
                match ($kind) {
                    'influence' => $this->assertGreaterThan(0, $what),
                    'item' => $this->assertFileExists(public_path('img/interface/items/' . implode('-', $what) . '.webp')),
                    default => $this->assertContains($what, config("cosmetics.{$kind}")),
                };
            }
            foreach (['en', 'es'] as $locale) {
                $this->assertTrue(trans()->hasForLocale("t_interface.season.names.{$season}", $locale));
            }
        }

        foreach (['avatar' => 'avatars', 'frame' => 'frames', 'emblem' => 'emblems', 'flag' => 'flags', 'title' => null] as $kind => $folder) {
            foreach (config("cosmetics.{$kind}") as $name) {
                if ($folder !== null) {
                    $this->assertFileExists(public_path("img/interface/{$folder}/{$name}.webp"));
                }
                $this->assertTrue(trans()->has($kind === 'avatar' ? "t_commander.ui.avatars.{$name}" : "t_interface.ui.looks.{$kind}.{$name}"));
            }
        }
        foreach (config('cosmetics.animated') as $name) {
            $this->assertFileExists(public_path("img/interface/avatars/{$name}-live.webp"));
            $this->assertFileExists(public_path("img/interface/avatars/{$name}-live-small.webp"));
        }
    }

    private function merits(int $merits): void
    {
        PlayerSeason::updateOrCreate(['user_id' => $this->currentUserId, 'season' => 1], ['merits' => $merits]);
    }

    /**
     * @return array<string, mixed>
     */
    private function season(): array
    {
        return $this->interfaceState($this->get('/rewards')->assertOk())['staff']['season'];
    }

    private function collect(string $track, int $level): TestResponse
    {
        return $this->postJson('/rewards/level', ['season' => 1, 'track' => $track, 'level' => $level]);
    }

    private function wear(string $kind, string|null $name): TestResponse
    {
        return $this->postJson('/options/look', ['kind' => $kind, 'name' => $name]);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function user(array $changes = []): User
    {
        if ($changes !== []) {
            User::whereKey($this->currentUserId)->update($changes);
        }

        return User::findOrFail($this->currentUserId);
    }
}
