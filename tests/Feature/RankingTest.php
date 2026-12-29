<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use OGame\Models\AllianceHighscore;
use OGame\Models\Highscore;
use OGame\Models\User;
use OGame\Models\UserTech;
use OGame\Services\AllianceService;
use OGame\Services\BuddyService;
use Tests\IsolatedAccountTestCase;

/**
 * Test the ranking of players and alliances.
 */
class RankingTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Highscore::query()->delete();
        AllianceHighscore::query()->delete();
    }

    /**
     * Test that every kind of points has an order of its own.
     */
    public function testPlayersByKind(): void
    {
        $ownId = $this->currentUserId;
        $this->createAndLoginUser();
        $rivalId = $this->currentUserId;
        $this->be(User::findOrFail($ownId));

        $this->rank($ownId, 1, 2);
        $this->rank($rivalId, 2, 1);
        $buddies = resolve(BuddyService::class);
        $buddies->acceptRequest($buddies->sendRequest($ownId, $rivalId)->id, $rivalId);

        $ranking = $this->interfaceState($this->get('/highscore'))['ranking'];
        $this->assertSame(['players', 'general', 1, 1], [$ranking['of'], $ranking['kind'], $ranking['ownRank'], $ranking['pages']]);
        $this->assertSame([$ownId, $rivalId], array_column($ranking['list'], 'id'));
        $this->assertSame('comrade', $ranking['list'][1]['relation']);
        $this->assertNull($ranking['list'][1]['online'], 'The ranking does not tell who is online.');
        $this->assertNull($ranking['list'][0]['ships']);

        $military = $this->get('/ajax/interface?page=ranking&type=3')->assertStatus(200)->json('ranking');
        $this->assertSame(2, $military['ownRank']);
        $this->assertSame([$rivalId, $ownId], array_column($military['list'], 'id'));
        $this->assertSame(0, $military['list'][0]['ships']);
    }

    /**
     * Test that the ranking opens where the player is, or the one that a link points to.
     */
    public function testPages(): void
    {
        foreach (User::factory()->count(100)->create() as $index => $user) {
            // Players count once they have a base and research.
            $research = new UserTech();
            $research->user_id = $user->id;
            $research->save();
            $this->rank($user->id, $index + 1, $index + 1);
        }
        $first = Highscore::where('general_rank', 1)->firstOrFail()->player_id;
        $last = Highscore::where('general_rank', 100)->firstOrFail()->player_id;
        $this->rank($this->currentUserId, 101, 101);

        $ranking = $this->interfaceState($this->get('/highscore'))['ranking'];
        $this->assertSame([2, 2, 101], [$ranking['page'], $ranking['pages'], $ranking['total']]);
        $this->assertSame([$this->currentUserId], array_column($ranking['list'], 'id'));

        // The last of the first hundred is still on the first page.
        $this->assertSame(1, $this->interfaceState($this->get('/highscore?searchRelId=' . $first))['ranking']['page']);
        $this->assertSame(1, $this->interfaceState($this->get('/highscore?searchRelId=' . $last))['ranking']['page']);
        $this->assertSame(1, $this->interfaceState($this->get('/highscore?page=1'))['ranking']['page']);
        $this->assertSame(2, $this->interfaceState($this->get('/highscore?page=9'))['ranking']['page']);
    }

    /**
     * Test the ranking of alliances.
     */
    public function testAlliances(): void
    {
        $alliance = resolve(AllianceService::class)->createAlliance($this->currentUserId, 'RNK' . random_int(10, 9999), 'Ranked ' . uniqid());
        AllianceHighscore::updateOrCreate(['alliance_id' => $alliance->id], $this->points(1, 1));
        $this->be(User::findOrFail($this->currentUserId));

        $ranking = $this->interfaceState($this->get('/highscore?category=2'))['ranking'];

        $this->assertSame(['alliances', $alliance->id, 1], [$ranking['of'], $ranking['ownId'], $ranking['ownRank']]);
        $this->assertSame([[$alliance->alliance_tag, 1, 1000, 1000]], array_map(
            fn (array $entry): array => [$entry['tag'], $entry['members'], $entry['score'], $entry['average']],
            $ranking['list'],
        ));
    }

    private function rank(int $playerId, int $general, int $military): void
    {
        Highscore::updateOrCreate(['player_id' => $playerId], $this->points($general, $military));
    }

    /**
     * @return array<string, int>
     */
    private function points(int $general, int $military): array
    {
        return [
            'general' => (int)(1000 / $general), 'general_rank' => $general,
            'economy' => 0, 'economy_rank' => $general,
            'research' => 0, 'research_rank' => $general,
            'military' => (int)(1000 / $military), 'military_rank' => $military,
        ];
    }
}
