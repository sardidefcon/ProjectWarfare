<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;
use OGame\Models\BattleReport as BattleReportModel;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Services\DebrisFieldService;

class BattleReport extends GameMessage
{
    private BattleReportModel|null $report = null;

    protected function initialize(): void
    {
        $this->key = 'battle_report';
        $this->params = [];
        $this->tab = 'fleets';
        $this->subtab = 'combat_reports';
    }

    /**
     * An empty report takes the place of one that is gone.
     */
    private function report(): BattleReportModel
    {
        return $this->report ??= BattleReportModel::find($this->message->battle_report_id) ?? new BattleReportModel();
    }

    /**
     * @inheritdoc
     */
    public function getSubject(): string
    {
        return __('Combat report :planet', ['planet' => $this->describe($this->battlefield())]);
    }

    /**
     * The report has no text, only figures.
     */
    public function getBody(): string
    {
        return '';
    }

    /**
     * Course and outcome of the battle.
     *
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        $report = $this->report();
        $general = $report->general ?? [];
        $rounds = $report->rounds ?? [];
        $last = $rounds === [] ? null : $rounds[array_key_last($rounds)];

        // Several players can attack together, but only one base is defended.
        $isDefender = $report->planet_user_id !== null && (int)$this->message->user_id === (int)$report->planet_user_id;
        $wreck = $isDefender ? $report->wreckage : ($general['attacker_wreckage'] ?? null);
        $retreat = $general['tactical_retreat'] ?? [];
        $debris = $this->amounts($report->debris ?? []);
        $left = array_map(fn (int $amount, int $taken): int => max(0, $amount - $taken), $debris, $this->amounts($report->debris ?? [], 'collected_'));

        return [
            'kind' => 'battle',
            'place' => $this->battlefield(),
            'viewer' => $isDefender ? 'defender' : 'attacker',
            'winner' => $this->winner($last),
            'attacker' => $this->attacker($last),
            'defender' => $this->side($report->defender ?? [], $last['defender_ships'] ?? null, [
                'name' => isset($general['platform_level']) ? __('t_interface.platforms.pirates') : User::find($report->planet_user_id)->username ?? __('Unknown'),
                'place' => $this->battlefield(),
            ]),
            'loot' => $this->amounts($report->loot ?? []),
            'influence' => (int)($report->loot['influence'] ?? 0),
            'lootPercentage' => (int)($report->loot['percentage'] ?? 0),
            'debris' => $debris,
            'debrisLeft' => $left,
            'salvageShips' => $this->salvageShips($left),
            'repaired' => $this->objects($report->repaired_defenses ?? []),
            'wreck' => $this->objects($wreck ?? []),
            'outpostChance' => (int)($general['moon_chance'] ?? 0),
            'outpostCreated' => (bool)($general['moon_created'] ?? false),
            'fled' => (bool)($retreat['defender_fled'] ?? false),
            'fledFuel' => (int)($retreat['deuterium_cost'] ?? 0),
            'sabotage' => (bool)($general['hamill_manoeuvre_triggered'] ?? false),
            'rounds' => array_map(fn (array $round): array => [
                'attacker' => $this->roundOf($round, 'attacker', 'defender'),
                'defender' => $this->roundOf($round, 'defender', 'attacker'),
            ], $rounds),
        ];
    }

    /**
     * @return array{name: string|null, coordinates: string, type: int}
     */
    private function battlefield(): array
    {
        $report = $this->report();

        return $this->place((int)$report->planet_galaxy, (int)$report->planet_system, (int)$report->planet_position, (int)$report->planet_type, $report->general['platform_level'] ?? null);
    }

    /**
     * Whoever has units left. Without any rounds there was nobody to defend.
     *
     * @param array<string, mixed>|null $last
     */
    private function winner(array|null $last): string
    {
        if ($last === null || array_sum($last['defender_ships']) === 0) {
            return $last === null || array_sum($last['attacker_ships']) > 0 ? 'attacker' : 'defender';
        }

        return array_sum($last['attacker_ships']) > 0 ? 'draw' : 'defender';
    }

    /**
     * Pirates and unknown forces have a negative id instead of a player.
     *
     * @param array<string, mixed>|null $last
     * @return array<string, mixed>
     */
    private function attacker(array|null $last): array
    {
        $attacker = $this->report()->attacker ?? [];
        $playerId = (int)($attacker['player_id'] ?? 0);
        $base = Planet::find((int)($attacker['planet_id'] ?? 0));

        return $this->side($attacker, $last['attacker_ships'] ?? null, [
            'name' => match ($playerId) {
                -1 => __('Pirates'),
                -2 => __('Aliens'),
                default => User::find($playerId)->username ?? __('Unknown'),
            },
            'place' => $base === null ? null : $this->place($base->galaxy, $base->system, $base->planet, $base->planet_type),
        ]);
    }

    /**
     * @param array<string, mixed> $side
     * @param array<string, int>|null $survivors Units left after the last round
     * @param array<string, mixed> $who
     * @return array<string, mixed>
     */
    private function side(array $side, array|null $survivors, array $who): array
    {
        return [
            ...$who,
            'class' => $side['character_class'] ?? null,
            'bonuses' => array_map(fn (string $technology): int => ($side["{$technology}_technology"] ?? 0) * 10, ['weapon', 'shielding', 'armor']),
            'losses' => (int)($side['resource_loss'] ?? 0),
            'units' => array_map(fn (array $unit): array => [
                ...$unit,
                'left' => $survivors === null ? $unit['amount'] : ($survivors[$unit['object']] ?? 0),
            ], $this->objects($side['units'] ?? [])),
        ];
    }

    /**
     * What one side did in a round, and what it had left at the end.
     *
     * @param array<string, mixed> $round
     * @return array<string, mixed>
     */
    private function roundOf(array $round, string $side, string $enemy): array
    {
        return [
            'hits' => (int)$round["hits_{$side}"],
            'strength' => (int)$round["full_strength_{$side}"],
            'absorbed' => (int)$round["absorbed_damage_{$enemy}"],
            'left' => array_sum($round["{$side}_ships"]),
            'lost' => $this->objects($round["{$side}_losses_in_this_round"]),
        ];
    }

    /**
     * @param array<string, int|float> $values
     * @return array{int, int, int}
     */
    private function amounts(array $values, string $prefix = ''): array
    {
        return [(int)($values["{$prefix}metal"] ?? 0), (int)($values["{$prefix}crystal"] ?? 0), (int)($values["{$prefix}deuterium"] ?? 0)];
    }

    /**
     * @param array<int, int> $debris
     */
    private function salvageShips(array $debris): int
    {
        if (array_sum($debris) === 0) {
            return 0;
        }

        $field = resolve(DebrisFieldService::class);
        $field->appendResources(new Resources($debris[0], $debris[1], $debris[2], 0));

        return $field->calculateRequiredRecyclers();
    }
}
