<?php

namespace Tests\Feature;

use OGame\Models\Alliance;
use OGame\Models\BuddyRequest;
use OGame\Models\Planet;
use OGame\Models\User;
use OGame\Services\ContinentMapService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * Chart of a continent, with the bases of all its regions.
 */
class ContinentMapTest extends IsolatedAccountTestCase
{
    /** A continent without bases, apart from those that a test adds. */
    private const int CONTINENT = 3;

    protected function setUp(): void
    {
        parent::setUp();

        Planet::where('galaxy', self::CONTINENT)->delete();
    }

    private function settle(int $user, int $region, int $location, int $type = 1, int $destroyed = 0): void
    {
        Planet::factory()->create([
            'user_id' => $user,
            'name' => "Base {$region}",
            'galaxy' => self::CONTINENT,
            'system' => $region,
            'planet' => $location,
            'planet_type' => $type,
            'destroyed' => $destroyed,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>> Bases by region.
     */
    private function bases(): array
    {
        return array_column($this->get('ajax/continent?continent=' . self::CONTINENT)->assertOk()->json('bases'), null, 'region');
    }

    public function testBasesShowWhoseTheyAre(): void
    {
        [$buddy, $partner, $stranger] = User::factory()->count(3)->create();
        BuddyRequest::create([
            'sender_user_id' => $buddy->id,
            'receiver_user_id' => $this->currentUserId,
            'status' => BuddyRequest::STATUS_ACCEPTED,
        ]);
        $alliance = Alliance::create(['alliance_tag' => 'CHART', 'alliance_name' => 'Chart makers', 'founder_user_id' => $partner->id]);
        User::whereIn('id', [$partner->id, $this->currentUserId])->update(['alliance_id' => $alliance->id]);

        User::whereKey($partner->id)->update(['time' => (string)now()->timestamp]);

        $this->settle($stranger->id, 40, 1);
        $this->settle($partner->id, 30, 2);
        $this->settle($buddy->id, 20, 3);
        $this->settle($this->currentUserId, 10, 4);

        $bases = $this->bases();
        $this->assertSame([10 => 'own', 20 => 'ally', 30 => 'ally', 40 => 'neutral'], array_map(fn (array $base): string => $base['relation'], $bases));
        $this->assertSame([
            'region' => 30,
            'location' => 2,
            'name' => 'Base 30',
            'owner' => $partner->username,
            'alliance' => 'CHART',
            'absence' => null,
            'isProtected' => false,
            'relation' => 'ally',
        ], $bases[30]);
    }

    public function testBasesShowWhoIsAway(): void
    {
        [$present, $inactive, $long, $holiday] = User::factory()->count(4)->create()->all();
        $seen = fn (int $days): string => (string)now()->subDays($days)->timestamp;
        User::whereKey($present->id)->update(['time' => $seen(6)]);
        User::whereKey($inactive->id)->update(['time' => $seen(7)]);
        User::whereKey($long->id)->update(['time' => $seen(28)]);
        User::whereKey($holiday->id)->update(['time' => $seen(28), 'vacation_mode' => true]);
        foreach ([$present, $inactive, $long, $holiday] as $index => $user) {
            $this->settle($user->id, 10 + $index, 1);
        }

        $this->assertSame(
            [10 => null, 11 => 'inactive', 12 => 'long_inactive', 13 => 'vacation'],
            array_map(fn (array $base): string|null => $base['absence'], $this->bases())
        );
    }

    public function testOutpostsAndAbandonedBasesAreNotShown(): void
    {
        $this->settle($this->currentUserId, 10, 4);
        $this->settle($this->currentUserId, 11, 4, type: 3);
        $this->settle($this->currentUserId, 12, 4, destroyed: 1);

        $this->assertSame([10], array_keys($this->bases()));
    }

    public function testContinentsOutsideTheWorldAreBroughtBack(): void
    {
        $last = resolve(SettingsService::class)->numberOfGalaxies();

        $this->get('ajax/continent?continent=0')->assertOk()->assertJsonPath('continent', 1);
        $this->get('ajax/continent?continent=99')->assertOk()->assertJsonPath('continent', $last);
    }

    public function testChartIsClosedDuringVacation(): void
    {
        User::where('id', $this->currentUserId)->update(['vacation_mode' => true]);

        $this->get('ajax/continent?continent=1')->assertForbidden();
    }

    /**
     * Without its files, a continent would be an empty screen.
     */
    public function testEveryContinentHasACompleteChart(): void
    {
        $charts = resolve(ContinentMapService::class);
        $count = config('region.world.charts');

        for ($continent = 1; $continent <= $count; $continent++) {
            $folder = public_path($charts->chart($continent));
            $this->assertFileExists("{$folder}/chart.webp");

            $chart = json_decode((string)file_get_contents("{$folder}/chart.json"), true);
            $this->assertCount(499, $chart['regions']);
            $this->assertNotEmpty($chart['coast']);
            foreach ($chart['regions'] as $region) {
                $this->assertCount(7, $region);
            }
        }

        $this->assertSame($charts->chart(1), $charts->chart($count + 1));
    }
}
