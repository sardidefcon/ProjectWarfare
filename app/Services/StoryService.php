<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Enums\Officer;
use OGame\GameObjects\Models\Enums\GameObjectType;
use OGame\Models\BuddyRequest;
use OGame\Models\DebrisField;
use OGame\Models\FleetMission;
use OGame\Models\PiratePlatform;
use OGame\Models\Planet;
use OGame\Models\Planet\Coordinate;
use OGame\Models\StoryDrill;
use OGame\Models\StoryStep;
use OGame\Models\User;

/**
 * The campaign of Captain Varga, which teaches the game: what each player has done, what they get
 * for it, the platform to practice on and the pretended attack. Nothing in it is an obligation.
 */
class StoryService
{
    /**
     * Steps that are not objectives.
     */
    private const string CHAPTER = 'chapter-';
    private const string END = 'end';
    private const string OFFICER = 'officer';

    /**
     * Units that never leave, and drones, which nobody would miss.
     */
    private const array NOT_SAVED = ['solar_satellite', 'crawler', 'espionage_probe'];

    /**
     * Steps that each player has done, and when.
     *
     * @var array<int, array<string, int>>
     */
    private array $steps = [];

    public function __construct(private DarkMatterService $influence, private ItemService $items, private OfficerService $officers, private PlatformService $platforms, private SettingsService $settings)
    {
    }

    /**
     * Brings the campaign up to date when a player does anything: what they already have, the screen
     * they are looking at, and the rewards that are waiting for them.
     */
    public function keepUp(PlayerService $player, string|null $route = null): void
    {
        if (!$this->isOpen($player) || $this->isFinished($player->getId())) {
            return;
        }

        $done = $this->steps($player->getId());
        $new = [];
        foreach ($this->objectives() as $key => $objective) {
            if (!isset($done[$key]) && $this->has($player, $key, $objective)) {
                $new[] = $key;
            }
        }

        $visited = config('story.visits')[$route] ?? null;
        if ($visited !== null && !isset($done[$visited]) && ($visited !== 'production' || $this->hasElectricity($player))) {
            $new[] = $visited;
        }

        $this->note($player, $new);
        $this->deliver($player);
        $this->preparePlatform($player);
    }

    /**
     * Writes down that objectives are done. Their rewards arrive the next time that the player does
     * something, because this can happen in the middle of a battle and without the player.
     *
     * @param array<int, string> $objectives
     */
    public function note(PlayerService $player, array $objectives): void
    {
        $objectives = array_diff($objectives, array_keys($this->steps($player->getId())));
        if ($objectives === [] || !$this->isOpen($player)) {
            return;
        }

        $this->save($player->getId(), array_values($objectives));
    }

    /**
     * Does an objective in front of the player, with its reward.
     */
    public function achieve(PlayerService $player, string $objective): void
    {
        $this->note($player, [$objective]);
        $this->deliver($player);
    }

    /**
     * Does the objectives that go with what MissionService counts.
     *
     * @param array<string, int> $actions
     */
    public function record(PlayerService $player, array $actions): void
    {
        $this->note($player, array_values(array_intersect_key(config('story.actions'), $actions)));
    }

    /**
     * Steps that a player has done, and when.
     *
     * @return array<string, int>
     */
    public function steps(int $userId): array
    {
        return $this->steps[$userId] ??= StoryStep::where('user_id', $userId)->orderBy('id')->pluck('done_at', 'step')->all();
    }

    /**
     * Objectives of all chapters, in order.
     *
     * @return array<string, array<string, mixed>>
     */
    public function objectives(): array
    {
        return array_merge(...array_column(config('story.chapters'), 'objectives'));
    }

    public function isChapterDone(int $userId, int $chapter): bool
    {
        return isset($this->steps($userId)[self::CHAPTER . $chapter]);
    }

    public function isFinished(int $userId): bool
    {
        return isset($this->steps($userId)[self::END]);
    }

    /**
     * Whether the officer that comes with the end of the campaign is still waiting.
     */
    public function isOfficerWaiting(int $userId): bool
    {
        return $this->isFinished($userId) && !isset($this->steps($userId)[self::OFFICER]);
    }

    /**
     * Starts the time of the officer that comes with the end of the campaign. Only once.
     *
     * @throws Exception
     */
    public function startOfficer(PlayerService $player): void
    {
        ['officer' => $officer, 'days' => $days] = config('story.officer');
        if (!$this->isFinished($player->getId()) || $this->save($player->getId(), [self::OFFICER], true) === 0) {
            throw new Exception(__('t_story.officer.not_available'));
        }

        $this->officers->give($player, Officer::from($officer), $days);
    }

    /* ---------- drill ---------- */

    public function drill(int $userId): StoryDrill|null
    {
        return StoryDrill::where('user_id', $userId)->first();
    }

    /**
     * Pretends that the pirates are on their way to the current base.
     *
     * @throws Exception
     */
    public function startDrill(PlayerService $player): void
    {
        $planet = $player->planets->current();
        if (!$this->isOpen($player)) {
            throw new Exception(__('t_interface.ui.blocked.vacation'));
        }
        if ($this->shipsIn($planet) === 0) {
            throw new Exception(__('t_story.drill.no_ships'));
        }

        $drill = $this->drill($player->getId());
        if ($drill !== null && $drill->saved === null) {
            throw new Exception(__('t_story.drill.running'));
        }

        // There is always somewhere to go: a place with wreckage can be visited even once it is empty.
        $refuge = $this->refuge($planet);
        DebrisField::firstOrCreate(['galaxy' => $refuge->galaxy, 'system' => $refuge->system, 'planet' => $refuge->position], ['metal' => 0, 'crystal' => 0, 'deuterium' => 0]);

        $now = (int)Date::now()->timestamp;
        StoryDrill::updateOrCreate(['user_id' => $player->getId()], [
            'planet_id' => $planet->getPlanetId(),
            'started_at' => $now,
            'hits_at' => $now + config('story.drill') * 60,
            'saved' => null,
            'ships' => 0,
            'exposed' => 0,
        ]);
    }

    /**
     * Ends the drill once its time has come. It has to go before anything else that happens to the
     * bases of the player, to see the port as it was then.
     */
    public function endDrill(PlayerService $player): void
    {
        $now = (int)Date::now()->timestamp;
        $drill = config('story.enabled') ? StoryDrill::where('user_id', $player->getId())->whereNull('saved')->where('hits_at', '<=', $now)->first() : null;
        if ($drill === null) {
            return;
        }

        if (!in_array($drill->planet_id, $player->planets->allIds())) {
            $drill->delete();

            return;
        }

        $planet = $player->planets->getById($drill->planet_id);
        $ships = $this->shipsIn($planet);
        // Those that had already come back, although nobody has unloaded them yet.
        $arrived = FleetMission::where('user_id', $player->getId())
            ->where('planet_id_to', $drill->planet_id)
            ->where('processed', 0)
            ->where('canceled', 0)
            ->where('time_arrival', '<=', $drill->hits_at)
            ->where(fn (Builder $query) => $query->whereNotNull('parent_id')->orWhere('mission_type', 4))
            ->get();
        foreach ($arrived as $mission) {
            $ships += $this->shipsOf($mission);
        }

        $isSaved = $ships === 0;
        $drill->update([
            'saved' => $isSaved,
            'ships' => $ships,
            // Raiders take half of what is not hidden.
            'exposed' => (int)floor(($planet->metal()->get() + $planet->crystal()->get() + $planet->deuterium()->get()) / 2),
        ]);
        if ($isSaved) {
            $this->note($player, ['drill']);
        }
    }

    /**
     * Where a fleet without expeditions nor other bases can hide: the wreckage of the platform.
     */
    public function refuge(PlanetService $planet): Coordinate
    {
        $coordinates = $planet->getPlanetCoordinates();

        return new Coordinate($coordinates->galaxy, $coordinates->system, $this->settings->platformPosition());
    }

    private function shipsIn(PlanetService $planet): int
    {
        $ships = 0;
        foreach (ObjectService::getShipObjects() as $ship) {
            $ships += in_array($ship->machine_name, self::NOT_SAVED) ? 0 : $planet->getObjectAmount($ship->machine_name);
        }

        return $ships;
    }

    private function shipsOf(FleetMission $mission): int
    {
        $ships = 0;
        foreach (ObjectService::getShipObjects() as $ship) {
            $ships += in_array($ship->machine_name, self::NOT_SAVED) ? 0 : (int)$mission->{$ship->machine_name};
        }

        return $ships;
    }

    /* ---------- what is done ---------- */

    private function isOpen(PlayerService $player): bool
    {
        return config('story.enabled') && !$player instanceof NPCPlayerService && !$player->isInVacationMode();
    }

    /**
     * Whether a player has what an objective asks for.
     *
     * @param array<string, mixed> $objective
     */
    private function has(PlayerService $player, string $key, array $objective): bool
    {
        if (isset($objective['objects'])) {
            return array_any($objective['objects'], fn (string $object): bool => $this->best($player, $object) >= $objective['amount'])
                // The ship stays at the base that it has established.
                || ($key === 'assault' && $this->hasSecondBase($player));
        }

        return match ($key) {
            'research' => $player->isResearching() || array_any(ObjectService::getResearchObjects(), fn ($research): bool => $player->getResearchLevel($research->machine_name) > 0),
            'base' => $this->hasSecondBase($player),
            'class' => $player->getUser()->character_class !== null,
            'alliance' => $player->getUser()->alliance_id !== null,
            // The answer does not depend on the player, so asking is enough.
            'comrade' => BuddyRequest::where('sender_user_id', $player->getId())
                ->orWhere(fn (Builder $query) => $query->where('receiver_user_id', $player->getId())->where('status', BuddyRequest::STATUS_ACCEPTED))
                ->exists(),
            default => false,
        };
    }

    /**
     * Level of a research, or the most that any base has of a building or unit.
     */
    private function best(PlayerService $player, string $object): int
    {
        $type = ObjectService::getObjectByMachineName($object)->type;
        if ($type === GameObjectType::Research) {
            return $player->getResearchLevel($object);
        }

        $isBuilding = in_array($type, [GameObjectType::Building, GameObjectType::Station]);

        return max([0, ...array_map(fn (PlanetService $planet): int => $isBuilding ? $planet->getObjectLevel($object) : $planet->getObjectAmount($object), $player->planets->allPlanets())]);
    }

    private function hasSecondBase(PlayerService $player): bool
    {
        return count($player->planets->allPlanets()) > 1;
    }

    private function hasElectricity(PlayerService $player): bool
    {
        $planet = $player->planets->current();

        return $planet->energyProduction()->get() > 0 && $planet->energy()->get() >= 0;
    }

    /**
     * @param array<int, string> $steps
     * @return int How many of them are new.
     */
    private function save(int $userId, array $steps, bool $rewarded = false): int
    {
        $now = Date::now();
        $isNew = StoryStep::insertOrIgnore(array_map(fn (string $step): array => [
            'user_id' => $userId,
            'step' => $step,
            'done_at' => (int)$now->timestamp,
            'rewarded' => $rewarded,
            'created_at' => $now,
            'updated_at' => $now,
        ], $steps));
        unset($this->steps[$userId]);

        return $isNew;
    }

    /* ---------- rewards ---------- */

    /**
     * Ends the chapters that are done and brings all the rewards that are waiting to the current base.
     */
    private function deliver(PlayerService $player): void
    {
        $userId = $player->getId();
        $done = $this->steps($userId);

        $ends = [];
        foreach (config('story.chapters') as $chapter => ['objectives' => $objectives]) {
            if (!isset($done[self::CHAPTER . $chapter]) && array_diff_key($objectives, $done) === []) {
                $ends[] = self::CHAPTER . $chapter;
            }
        }
        if (!isset($done[self::END]) && array_diff_key($this->objectives(), $done) === []) {
            $ends[] = self::END;
        }
        if ($ends !== []) {
            $this->save($userId, $ends);
        }

        if (StoryStep::where('user_id', $userId)->where('rewarded', false)->doesntExist()) {
            return;
        }

        $planet = $player->planets->current();
        DB::transaction(function () use ($player, $planet, $userId): void {
            foreach (StoryStep::where('user_id', $userId)->where('rewarded', false)->lockForUpdate()->get() as $step) {
                $this->give($player, $planet->getPlanetId(), $this->reward($step->step));
                $step->update(['rewarded' => true]);
            }
        });
        $planet->reloadPlanet();
        $player->getUser()->refresh();
    }

    /**
     * What a step gives.
     *
     * @return array<string, mixed>
     */
    public function reward(string $step): array
    {
        return match (true) {
            $step === self::END => config('story.end'),
            str_starts_with($step, self::CHAPTER) => config('story.chapters')[(int)substr($step, strlen(self::CHAPTER))]['reward'] ?? [],
            default => $this->objectives()[$step]['reward'] ?? [],
        };
    }

    /**
     * @param array<string, mixed> $reward
     */
    private function give(PlayerService $player, int $planetId, array $reward): void
    {
        $columns = array_intersect_key($reward, array_flip(['metal', 'crystal', 'deuterium']));
        if (isset($reward['ship'])) {
            [$ship, $amount] = $reward['ship'];
            $columns[$ship] = $amount;
        }
        if ($columns !== []) {
            Planet::whereKey($planetId)->incrementEach($columns);
        }
        if (isset($reward['item'])) {
            $this->items->give($player->getId(), ...$reward['item']);
        }
        if (isset($reward['class_change'])) {
            User::whereKey($player->getId())->update(['class_change_until' => Date::now()->addDays($reward['class_change'])]);
        }
        if (isset($reward['influence'])) {
            $this->influence->credit(User::findOrFail($player->getId()), $reward['influence'], DarkMatterTransactionType::STORY->value, 'Finished the campaign');
        }
    }

    /* ---------- platform ---------- */

    /**
     * Keeps a small platform near the first base, that only this player sees, until they have beaten one.
     */
    private function preparePlatform(PlayerService $player): void
    {
        $userId = $player->getId();
        $done = $this->steps($userId);
        $home = $player->planets->first();
        if ($home === null || isset($done['platform']) || !(isset($done['drone']) || $this->isChapterDone($userId, 3))) {
            return;
        }

        $now = (int)Date::now()->timestamp;
        if (PiratePlatform::where('user_id', $userId)->whereNull('destroyed_at')->where('expires_at', '>', $now)->exists()) {
            return;
        }

        $coordinates = $home->getPlanetCoordinates();
        $this->platforms->create($coordinates->galaxy, $coordinates->system, config('story.platform.level'), $now + config('story.platform.days') * 86400, $userId);
    }
}
