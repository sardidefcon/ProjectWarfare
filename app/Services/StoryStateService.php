<?php

namespace OGame\Services;

use OGame\Enums\FleetMissionStatus;
use OGame\Models\Enums\PlanetType;

/**
 * Describes the campaign of Captain Varga to the interface.
 */
class StoryStateService
{
    /**
     * Screen where each objective is done, and what has to be open on it.
     */
    private const array PLACES = [
        'solar' => ['resources.index', ['open' => 'solar_plant']],
        'mine' => ['resources.index', ['open' => 'metal_mine']],
        'electronics' => ['resources.index', ['open' => 'crystal_mine']],
        'refinery' => ['resources.index', ['open' => 'deuterium_synthesizer']],
        'production' => ['resources.settings', []],
        'factory' => ['facilities.index', ['open' => 'robot_factory']],
        'laboratory' => ['facilities.index', ['open' => 'research_lab']],
        'research' => ['research.index', ['open' => 'energy_technology']],
        'storage' => ['resources.index', ['open' => 'metal_store']],
        'arsenal' => ['facilities.index', ['open' => 'shipyard']],
        'defense' => ['defense.index', ['open' => 'rocket_launcher']],
        'patrol' => ['shipyard.index', ['open' => 'light_fighter']],
        'supply' => ['shipyard.index', ['open' => 'small_cargo']],
        'drone' => ['shipyard.index', ['open' => 'espionage_probe']],
        'map' => ['galaxy.index', []],
        'scout' => ['galaxy.index', []],
        'report' => ['messages.index', ['folder' => 'recon']],
        'platform' => ['galaxy.index', []],
        'battle' => ['messages.index', ['folder' => 'combat']],
        'recall' => ['fleet.movement', []],
        'expeditions' => ['research.index', ['open' => 'astrophysics']],
        'market' => ['market.index', []],
        'item' => ['shop.index', ['go' => 'time']],
        'assault' => ['shipyard.index', ['open' => 'colony_ship']],
        'climates' => ['galaxy.index', ['world' => 1]],
        'base' => ['galaxy.index', []],
        'resources' => ['fleet.index', []],
        'class' => ['characterclass.index', []],
        'alliance' => ['alliance.index', []],
        'comrade' => ['buddies.index', []],
        'officers' => ['premium.index', []],
    ];

    /**
     * How many of the last steps the interface can tell about at once.
     */
    private const int NEWS = 3;

    private const int RECYCLE = 8;
    private const int EXPEDITION = 15;

    public function __construct(private PlayerService $player, private StoryService $story, private SettingsService $settings)
    {
    }

    /**
     * The whole campaign, for its own screen.
     *
     * @return array<string, mixed>|null
     */
    public function page(): array|null
    {
        if (!config('story.enabled')) {
            return null;
        }

        $userId = $this->player->getId();

        return [
            'chapters' => array_map(fn (int|string $number): array => $this->chapter((int)$number), array_keys(config('story.chapters'))),
            'farewell' => __('t_story.farewell'),
            'reward' => $this->reward(config('story.end')),
            'waiting' => $this->isWaiting('end'),
            'finished' => $this->story->isFinished($userId),
            'officerWaiting' => $this->story->isOfficerWaiting($userId),
            'officerDays' => config('story.officer.days'),
            'paused' => $this->player->isInVacationMode(),
        ];
    }

    /**
     * How far the player is, for all screens.
     *
     * @return array<string, mixed>|null
     */
    public function summary(): array|null
    {
        if (!config('story.enabled')) {
            return null;
        }

        $steps = $this->story->steps($this->player->getId());
        $objectives = $this->story->objectives();
        $done = array_intersect_key($steps, $objectives);

        return [
            'done' => count($done),
            'total' => count($objectives),
            // The interface tells the player about those that it has not seen yet.
            'steps' => count($steps),
            'last' => array_map($this->news(...), array_slice(array_keys($steps), -self::NEWS)),
            'guide' => $this->story->hasGuide($this->player),
            'welcome' => $this->welcome(),
            'log' => $this->log(),
            // The week of the Chief of Staff waits with the other things of the player.
            'officerDays' => $this->story->isOfficerWaiting($this->player->getId()) ? config('story.officer.days') : null,
            'drill' => $this->drill(),
        ];
    }

    /**
     * What Varga says to those who have not answered her yet.
     *
     * @return array<string, mixed>|null
     */
    private function welcome(): array|null
    {
        if ($this->story->hasGuide($this->player) !== null || $this->story->isFinished($this->player->getId())) {
            return null;
        }

        return [...__('t_story.welcome'), 'opening' => $this->currentChapter() === null ? '' : __("t_story.chapters.{$this->currentChapter()}.opening")];
    }

    /**
     * What is left to do in the current chapter, and the rewards that are waiting from the others.
     *
     * @return array<string, mixed>|null
     */
    private function log(): array|null
    {
        $number = $this->currentChapter();
        $chapter = $number === null ? null : $this->chapter($number);
        $here = $chapter === null ? [] : ["chapter-{$number}", ...array_column($chapter['objectives'], 'key')];
        $waiting = $this->story->waiting($this->player->getId());
        if ($chapter === null && $waiting === [] && !$this->story->isOfficerWaiting($this->player->getId())) {
            return null;
        }

        return [
            'chapter' => $chapter === null ? null : array_diff_key($chapter, ['opening' => '', 'closing' => '']),
            'others' => array_map($this->news(...), array_values(array_diff($waiting, $here))),
            'waiting' => count($waiting),
        ];
    }

    /**
     * The first chapter with something left to do or to collect.
     */
    private function currentChapter(): int|null
    {
        $number = array_find(
            array_keys(config('story.chapters')),
            fn (int|string $number): bool => !$this->story->isChapterDone($this->player->getId(), (int)$number) || $this->isWaiting("chapter-{$number}")
        );

        return $number === null ? null : (int)$number;
    }

    private function isWaiting(string $step): bool
    {
        return in_array($step, $this->story->waiting($this->player->getId()), true);
    }

    /**
     * The pretended attack, among the fleets of the player.
     *
     * @return array<string, mixed>|null
     */
    public function drillFleet(): array|null
    {
        $drill = config('story.enabled') ? $this->story->drill($this->player->getId()) : null;
        if ($drill === null || $drill->saved !== null || !in_array($drill->planet_id, $this->player->planets->allIds())) {
            return null;
        }

        $planet = $this->player->planets->getById($drill->planet_id);

        return [
            'id' => 0,
            'mission' => __('t_story.ui.drill'),
            'type' => 1,
            'status' => FleetMissionStatus::Hostile->value,
            'returning' => false,
            'holding' => false,
            'from' => ['name' => __('t_interface.platforms.pirates'), 'coordinates' => $this->story->refuge($planet)->asString(), 'type' => PlanetType::Platform->value],
            'to' => ['name' => $planet->getPlanetName(), 'coordinates' => $planet->getPlanetCoordinates()->asString(), 'type' => $planet->getPlanetType()->value],
            'start' => $drill->started_at,
            'end' => $drill->hits_at,
            'home' => null,
            'units' => null,
            'unitCount' => 12,
            'cargo' => null,
            'recallable' => false,
            'joint' => null,
            'canInvite' => false,
            'drill' => $this->refugeUrl($planet),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function chapter(int $number): array
    {
        $chapter = config('story.chapters')[$number];

        return [
            'number' => $number,
            ...__("t_story.chapters.{$number}"),
            'done' => $this->story->isChapterDone($this->player->getId(), $number),
            'waiting' => $this->isWaiting("chapter-{$number}"),
            'reward' => $this->reward($chapter['reward']),
            'objectives' => array_map(fn (int|string $key): array => $this->objective((string)$key), array_keys($chapter['objectives'])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function objective(string $key): array
    {
        return [
            'key' => $key,
            ...__("t_story.objectives.{$key}"),
            'done' => isset($this->story->steps($this->player->getId())[$key]),
            'waiting' => $this->isWaiting($key),
            'reward' => $this->reward($this->story->reward($key)),
            'url' => $this->url($key),
        ];
    }

    /**
     * Where an objective can be done. The drill starts right in the campaign.
     */
    private function url(string $key): string|null
    {
        return match ($key) {
            'drill' => null,
            'salvage' => $this->refugeUrl($this->player->planets->current(), false),
            'expedition' => $this->fleetUrl($this->settings->expeditionPosition(), PlanetType::Planet, self::EXPEDITION),
            default => route(...self::PLACES[$key]),
        };
    }

    /**
     * The fleet screen, ready to go to the wreckage of the platform.
     */
    private function refugeUrl(PlanetService $planet, bool $everyone = true): string
    {
        return $this->fleetUrl($this->settings->platformPosition(), PlanetType::DebrisField, self::RECYCLE, $everyone ? ['all' => 1, 'cp' => $planet->getPlanetId()] : []);
    }

    /**
     * @param array<string, int> $more
     */
    private function fleetUrl(int $position, PlanetType $type, int $mission, array $more = []): string
    {
        $coordinates = $this->player->planets->current()->getPlanetCoordinates();

        return route('fleet.index', ['galaxy' => $coordinates->galaxy, 'system' => $coordinates->system, 'position' => $position, 'type' => $type->value, 'mission' => $mission, ...$more]);
    }

    /**
     * How the last drill went, or when the current one ends.
     *
     * @return array<string, mixed>|null
     */
    private function drill(): array|null
    {
        $drill = $this->story->drill($this->player->getId());

        return $drill === null ? null : ['end' => $drill->hits_at, 'saved' => $drill->saved, 'ships' => $drill->ships, 'exposed' => $drill->exposed];
    }

    /**
     * What to tell the player when a step is done.
     *
     * @return array{step: string, name: string, reward: array<int, array<string, mixed>>}
     */
    private function news(string $step): array
    {
        return [
            'step' => $step,
            'name' => match (true) {
                $step === 'end' => __('t_story.ui.finished'),
                $step === 'officer' => __('t_story.ui.officer_started'),
                str_starts_with($step, 'chapter-') => __('t_story.chapters.' . substr($step, 8) . '.name'),
                default => __("t_story.objectives.{$step}.name"),
            },
            'reward' => $this->reward($this->story->reward($step)),
        ];
    }

    /**
     * @param array<string, mixed> $reward
     * @return array<int, array{image: string, name: string, amount: int, use: string}>
     */
    private function reward(array $reward): array
    {
        $list = [];
        foreach (['metal' => 'materials', 'crystal' => 'components', 'deuterium' => 'fuel', 'influence' => 'influence'] as $kind => $name) {
            if (isset($reward[$kind])) {
                $list[] = ['image' => $name, 'name' => __("t_interface.ui.{$name}"), 'amount' => $reward[$kind], 'use' => ''];
            }
        }
        if (isset($reward['ship'])) {
            [$ship, $amount] = $reward['ship'];
            $list[] = ['image' => "objects/{$ship}", 'name' => ObjectService::getUnitObjectByMachineName($ship)->title, 'amount' => $amount, 'use' => ''];
        }
        if (isset($reward['item'])) {
            [$item, $quality] = $reward['item'];
            $list[] = ['image' => "items/{$item}-{$quality}", 'name' => __("t_resources.{$item}.title") . ' (' . __("t_interface.ui.qualities.{$quality}") . ')', 'amount' => 1, 'use' => __("t_interface.staff.items.{$item}")];
        }
        if (isset($reward['class_change'])) {
            $list[] = ['image' => 'classes/warrior', 'name' => __('t_commander.gift'), 'amount' => 1, 'use' => __('t_commander.gift_use', ['days' => $reward['class_change']])];
        }

        return $list;
    }
}
