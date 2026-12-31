<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use OGame\Enums\SimulatedState;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\FleetMission;
use OGame\Models\Highscore;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Models\UserTech;
use OGame\Services\NewbieProtectionService;
use OGame\Services\ObjectService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;
use OGame\Services\SimulatedPlayerService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\IsolatedAccountTestCase;

/**
 * Much stronger players cannot attack those who are starting.
 */
class NewbieProtectionTest extends IsolatedAccountTestCase
{
    private const int ATTACK = 1;
    private const int TRANSPORT = 3;
    private const int RECON = 6;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planetAddUnit('cruiser', 10);
        $this->planetAddUnit('espionage_probe', 10);
        $this->planetAddUnit('small_cargo', 10);
        $this->planetAddUnit('interplanetary_missile', 5);
        $this->planetAddResources(new Resources(0, 0, 100000, 0));
        $this->playerSetResearchLevel('impulse_drive', 6);
        $this->playerSetResearchLevel('espionage_technology', 1);
    }

    private function score(int $user, int $points): void
    {
        Highscore::updateOrCreate(['player_id' => $user], ['general' => $points]);
        $this->app->forgetInstance(PlayerServiceFactory::class);
    }

    /**
     * Another player with a base in the same region.
     */
    private function neighbour(int $points, int $daysAway = 0): User
    {
        $user = User::factory()->create();
        User::whereKey($user->id)->update(['time' => (string)now()->subDays($daysAway)->timestamp]);
        UserTech::firstOrCreate(['user_id' => $user->id]);
        $this->score($user->id, $points);

        Planet::factory()->create(['user_id' => $user->id, 'planet_type' => 1, 'destroyed' => 0, ...$this->freeLocation()]);

        return $user->refresh();
    }

    /**
     * @return array{galaxy: int, system: int, planet: int} In the region of this player, as the ships have fuel for no more.
     */
    private function freeLocation(): array
    {
        $home = $this->planetService->getPlanetCoordinates();
        $taken = Planet::where('galaxy', $home->galaxy)->where('system', $home->system)->pluck('planet')->all();

        return ['galaxy' => $home->galaxy, 'system' => $home->system, 'planet' => array_values(array_diff(range(1, 10), $taken))[0]];
    }

    private function base(User $user): Planet
    {
        return Planet::where('user_id', $user->id)->firstOrFail();
    }

    private function player(int $id): PlayerService
    {
        return resolve(PlayerServiceFactory::class)->make($id, true);
    }

    /**
     * @param array<string, int> $units
     */
    private function send(Planet $base, int $mission, array $units, string $action = 'send-fleet'): TestResponse
    {
        $ships = [];
        foreach ($units as $name => $amount) {
            $ships['am' . ObjectService::getUnitObjectByMachineName($name)->id] = $amount;
        }

        return $this->post("/ajax/fleet/dispatch/{$action}", [
            'galaxy' => $base->galaxy, 'system' => $base->system, 'position' => $base->planet, 'type' => 1, 'mission' => $mission, 'speed' => 10,
            'metal' => 0, 'crystal' => 0, 'deuterium' => 0, '_token' => csrf_token(), ...$ships,
        ])->assertOk();
    }

    private function fireAt(Planet $base): TestResponse
    {
        return $this->postJson('/ajax/galaxy/missile-attack', [
            'galaxy' => $base->galaxy, 'system' => $base->system, 'position' => $base->planet, 'type' => 1, 'missile_count' => 1, 'target_priority' => 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rowOf(Planet $base): array
    {
        $rows = $this->post('ajax/galaxy', ['galaxy' => $base->galaxy, 'system' => $base->system, '_token' => csrf_token()])->assertOk()->json('system.galaxyContent');

        return array_column($rows, null, 'position')[$base->planet];
    }

    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function points(): array
    {
        return [
            'nobody has points yet' => [0, 0, false],
            'brand new' => [0, 1, true],
            'five times more' => [1000, 5000, false],
            'more than five times more' => [1000, 5001, true],
            'last point of the first limit' => [49999, 250000, true],
            'second limit, less than ten times more' => [50000, 500000, false],
            'second limit, more than ten times more' => [50000, 500001, true],
            'above both limits' => [500000, 50000000, false],
            'weaker attacker' => [5000, 10, false],
        ];
    }

    #[DataProvider('points')]
    public function testPointsDecide(int $points, int $attackerPoints, bool $isProtected): void
    {
        $this->assertSame($isProtected, resolve(NewbieProtectionService::class)->covers($points, $attackerPoints));
    }

    public function testMuchWeakerPlayersCannotBeAttacked(): void
    {
        $user = $this->neighbour(1000);
        $base = $this->base($user);
        $this->score($this->currentUserId, 6000);

        // The map, the dossier and the fleet screen say why.
        $why = 'This player is protected: you have more than 5 times their points.';
        $row = $this->rowOf($base);
        $this->assertTrue($row['player']['isNewbie']);
        $this->assertSame($why, $row['player']['protection']);
        $this->assertFalse($row['actions']['canEspionage']);
        $this->assertFalse($row['actions']['canMissileAttack']);
        $chart = array_column($this->get("ajax/continent?continent={$base->galaxy}")->assertOk()->json('bases'), 'isProtected', 'owner');
        $this->assertTrue($chart[$user->username]);

        $check = $this->send($base, self::ATTACK, ['cruiser' => 1], 'check-target');
        $this->assertSame($why, $check->json('notice'));
        $this->assertFalse($check->json('orders.1'));
        $this->assertSame($why, array_column($check->json('missions'), 'reason', 'type')[self::ATTACK]);

        $this->assertSame($why, $this->send($base, self::ATTACK, ['cruiser' => 1])->json('errors.0.message'));
        $this->assertSame($why, $this->send($base, self::RECON, ['espionage_probe' => 1])->json('errors.0.message'));
        $this->fireAt($base)->assertStatus(400)->assertJsonPath('error', $why);
        $this->assertSame(0, FleetMission::where('user_id', $this->currentUserId)->count());

        // They can still be helped.
        $this->assertTrue($this->send($base, self::TRANSPORT, ['small_cargo' => 1])->json('success'));
    }

    public function testInactivePlayersAreNotProtected(): void
    {
        $base = $this->base($this->neighbour(1000, 7));
        $this->score($this->currentUserId, 6000);

        $this->assertFalse($this->rowOf($base)['player']['isNewbie']);
        $this->assertTrue($this->send($base, self::RECON, ['espionage_probe' => 1])->json('success'));
        $this->assertTrue($this->send($base, self::ATTACK, ['cruiser' => 1])->json('success'));
    }

    public function testAttackingAMuchStrongerPlayerCostsTheProtection(): void
    {
        $user = $this->neighbour(6000);
        $base = $this->base($user);
        $this->score($this->currentUserId, 1000);
        $protection = resolve(NewbieProtectionService::class);
        $isSafe = fn (): bool => $protection->isProtected($this->player($this->currentUserId), $this->player($user->id));

        $this->assertStringContainsString('7 days', $this->rowOf($base)['player']['protection']);
        $this->assertStringContainsString('7 days', $this->send($base, self::ATTACK, ['cruiser' => 1], 'check-target')->json('notice'));

        // To look at them costs nothing.
        $this->assertTrue($this->send($base, self::RECON, ['espionage_probe' => 1])->json('success'));
        $this->assertTrue($isSafe());

        $this->assertTrue($this->send($base, self::ATTACK, ['cruiser' => 1])->json('success'));
        $this->assertFalse($isSafe());
        $this->assertNull($this->rowOf($base)['player']['protection']);

        User::whereKey($this->currentUserId)->update(['outlaw_until' => now()->subMinute()]);
        $this->assertTrue($isSafe());

        // Missiles are an attack as well.
        $this->fireAt($base)->assertOk();
        $this->assertFalse($isSafe());
    }

    public function testAttackingAnInactivePlayerCostsNothing(): void
    {
        $base = $this->base($this->neighbour(6000, 30));
        $this->score($this->currentUserId, 1000);

        $this->assertTrue($this->send($base, self::ATTACK, ['cruiser' => 1])->json('success'));
        $this->assertFalse(User::whereKey($this->currentUserId)->firstOrFail()->isOutlaw());
    }

    public function testSimulatedPlayersAreForEverybody(): void
    {
        $simulated = resolve(SimulatedPlayerService::class);
        foreach ([1, 5] as $level) {
            $player = $simulated->create(SimulatedState::Active, $level);
            $this->assertNotNull($player);
            $base = Planet::where('user_id', $player->user_id)->firstOrFail();
            $base->forceFill($this->freeLocation())->save();

            foreach ([0, 5000000] as $points) {
                $this->score($this->currentUserId, $points);
                $this->assertNull($this->rowOf($base)['player']['protection']);
                $this->assertTrue($this->send($base, self::ATTACK, ['cruiser' => 1], 'check-target')->json('orders.1'), "Level {$level} with {$points} points");
            }
        }
        $this->score($this->currentUserId, 0);
        $this->assertTrue($this->send($base, self::ATTACK, ['cruiser' => 1])->json('success'));
        $this->assertFalse(User::whereKey($this->currentUserId)->firstOrFail()->isOutlaw());
    }

    public function testServerSettings(): void
    {
        $settings = resolve(SettingsService::class);
        $protection = resolve(NewbieProtectionService::class);
        $settings->set('protection_points', 100);
        $settings->set('protection_ratio', 2);
        $settings->set('protection_points_late', 0);

        $this->assertTrue($protection->covers(99, 199));
        $this->assertFalse($protection->covers(100, 100000));

        $settings->set('protection_points', 0);
        $settings->set('protection_points_late', 500000);
        $this->assertFalse($protection->covers(0, 100000));
    }
}
