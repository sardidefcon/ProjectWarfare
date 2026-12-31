<?php

namespace OGame\Services;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\Absence;
use OGame\Enums\BaseRelation;
use OGame\Models\BuddyRequest;
use OGame\Models\Enums\PlanetType;
use stdClass;

/**
 * Bases on the chart of a continent. It can have thousands of them, so they are read in one
 * query, with only what the chart shows.
 */
class ContinentMapService
{
    public function __construct(private BuddyService $buddyService, private SettingsService $settings, private NewbieProtectionService $protection)
    {
    }

    /**
     * Folder with the painting of a continent and the course of its coast. Larger worlds repeat
     * the shapes, whose climates follow the same pattern as the continents.
     */
    public function chart(int $continent): string
    {
        return '/img/continents/' . (($continent - 1) % (int)config('region.world.charts') + 1);
    }

    /**
     * Regions of a continent that are islands on its chart.
     *
     * @return array<int, int>
     */
    public function islands(int $continent): array
    {
        $chart = json_decode((string)file_get_contents(public_path($this->chart($continent) . '/chart.json')), true);
        $count = $this->settings->systemsPerGalaxy();

        // Smaller worlds use some of the regions, spread evenly, just as the interface does.
        return array_values(array_filter(
            range(1, $count),
            fn (int $region): bool => (bool)$chart['regions'][intdiv(($region - 1) * count($chart['regions']), $count)][6]
        ));
    }

    /**
     * @return array<int, array{region: int, location: int, name: string, owner: string, alliance: string|null, absence: string|null, isProtected: bool, relation: string}>
     */
    public function bases(int $continent, PlayerService $viewer): array
    {
        $alliance = $viewer->getUser()->alliance_id;
        $buddies = $this->buddyService->getBuddies($viewer->getId())
            ->map(fn (BuddyRequest $request): int => $request->sender_user_id === $viewer->getId() ? $request->receiver_user_id : $request->sender_user_id)
            ->flip();

        return DB::table('planets')
            ->join('users', 'users.id', '=', 'planets.user_id')
            ->leftJoin('highscores', 'highscores.player_id', '=', 'users.id')
            ->leftJoin('simulated_players', 'simulated_players.user_id', '=', 'users.id')
            ->leftJoin('alliances', 'alliances.id', '=', 'users.alliance_id')
            ->where('planets.galaxy', $continent)
            ->where('planets.system', '<=', $this->settings->systemsPerGalaxy())
            ->where('planets.planet_type', PlanetType::Planet->value)
            ->where('planets.destroyed', 0)
            ->orderBy('planets.system')
            ->orderBy('planets.planet')
            ->get(['planets.system', 'planets.planet', 'planets.name', 'planets.user_id', 'users.username', 'users.time', 'users.vacation_mode', 'users.alliance_id', 'users.outlaw_until', 'alliances.alliance_tag', 'highscores.general', 'simulated_players.id as simulation'])
            ->map(fn (stdClass $base): array => [
                'region' => (int)$base->system,
                'location' => (int)$base->planet,
                'name' => $base->name,
                'owner' => $base->username,
                'alliance' => $base->alliance_tag,
                'absence' => (int)$base->user_id === $viewer->getId() ? null : Absence::of((int)$base->time, (bool)$base->vacation_mode)?->value,
                'isProtected' => $this->isProtected($base, $viewer),
                'relation' => (match (true) {
                    (int)$base->user_id === $viewer->getId() => BaseRelation::Own,
                    ($alliance !== null && $base->alliance_id === $alliance) || $buddies->has($base->user_id) => BaseRelation::Ally,
                    default => BaseRelation::Neutral,
                })->value,
            ])
            ->all();
    }

    /**
     * The same as NewbieProtectionService::isProtected(), without reading thousands of players one by one.
     */
    private function isProtected(stdClass $base, PlayerService $viewer): bool
    {
        return (int)$base->user_id !== $viewer->getId()
            && $base->simulation === null
            && Absence::of((int)$base->time, false) === null
            && ($base->outlaw_until === null || Date::parse($base->outlaw_until)->isPast())
            && $this->protection->covers((int)$base->general, $viewer->getCachedGeneralScore());
    }
}
