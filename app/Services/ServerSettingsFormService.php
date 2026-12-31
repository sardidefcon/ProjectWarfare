<?php

namespace OGame\Services;

use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\GameConstants\UniverseConstants;

/**
 * Every setting of the server that can be changed from the administration: its value, and how to ask for it.
 */
class ServerSettingsFormService
{
    /** Shares of what is lost in a battle that can be left behind. */
    private const array SHARES = [0, 30, 40, 50, 60, 70, 80];

    /** Settings that are stored under another name. */
    private const array STORED_AS = ['hamill_probability' => 'hamill_manoeuvre_chance'];

    public function __construct(private SettingsService $settings, private ClimateService $climates)
    {
    }

    /**
     * Settings by section. Fields of the climates have a label of their own, the others one in t_admin.fields.
     *
     * @return array<string, array<int, array{name: string, type: string, value: string|int|float, options?: array<int, int|string>, label?: string, group?: string}>>
     */
    public function sections(): array
    {
        $settings = $this->settings;

        return [
            'general' => [
                $this->field('universe_name', 'text', $settings->universeName()),
                $this->field('economy_speed', 'count', $settings->economySpeed()),
                $this->field('research_speed', 'count', $settings->researchSpeed()),
                $this->field('fleet_speed_war', 'count', $settings->fleetSpeedWar()),
                $this->field('fleet_speed_holding', 'count', $settings->fleetSpeedHolding()),
                $this->field('fleet_speed_peaceful', 'count', $settings->fleetSpeedPeaceful()),
                $this->field('queue_slots', 'count', $settings->queueSlots(false)),
                $this->field('queue_slots_chief_of_staff', 'count', $settings->queueSlots(true)),
                $this->field('highscore_admin_visible', 'switch', (int)$settings->highscoreAdminVisible()),
            ],
            'accounts' => [
                $this->field('confirm_email', 'switch', (int)$settings->confirmEmailOn()),
                $this->field('confirm_email_hours', 'number', $settings->confirmEmailHours()),
                $this->field('registrations_per_address', 'number', $settings->registrationsPerAddress()),
            ],
            'bases' => [
                $this->field('registration_planet_amount', 'count', $settings->registrationPlanetAmount()),
                $this->field('planet_fields_bonus', 'choice', $settings->planetFieldsBonus(), [0, 10, 25, 30]),
                $this->field('basic_income_metal', 'number', $settings->basicIncomeMetal()),
                $this->field('basic_income_crystal', 'number', $settings->basicIncomeCrystal()),
                $this->field('basic_income_deuterium', 'number', $settings->basicIncomeDeuterium()),
                $this->field('basic_income_energy', 'number', $settings->basicIncomeEnergy()),
                $this->field('planet_relocation_cost', 'number', (int)$settings->get('planet_relocation_cost', 240000)),
                $this->field('planet_relocation_duration', 'number', (int)$settings->get('planet_relocation_duration', 86400)),
            ],
            'influence' => [
                $this->field('dark_matter_bonus', 'number', $settings->darkMatterBonus()),
                $this->field('dark_matter_regen_enabled', 'switch', (int)$settings->get('dark_matter_regen_enabled', 0)),
                $this->field('dark_matter_regen_amount', 'number', (int)$settings->get('dark_matter_regen_amount', 150000)),
                $this->field('dark_matter_regen_period', 'count', (int)$settings->get('dark_matter_regen_period', 604800)),
            ],
            'battles' => [
                $this->field('battle_engine', 'choice', $settings->battleEngine(), ['rust', 'php']),
                $this->field('alliance_combat_system_on', 'switch', $settings->allianceCombatSystemOn()),
                $this->field('alliance_cooldown_days', 'number', $settings->allianceCooldownDays()),
                $this->field('debris_field_from_ships', 'share', $settings->debrisFieldFromShips(), self::SHARES),
                $this->field('debris_field_from_defense', 'share', $settings->debrisFieldFromDefense(), self::SHARES),
                $this->field('debris_field_deuterium_on', 'switch', $settings->debrisFieldDeuteriumOn()),
                $this->field('maximum_moon_chance', 'share', $settings->maximumMoonChance(), range(0, 100, 10)),
                $this->field('hamill_probability', 'count', $settings->hamillManoeuvreChance()),
            ],
            'damaged' => [
                $this->field('wreck_field_min_resources_loss', 'number', $settings->wreckFieldMinResourcesLoss()),
                $this->field('wreck_field_min_fleet_percentage', 'number', $settings->wreckFieldMinFleetPercentage()),
                $this->field('wreck_field_lifetime_hours', 'number', $settings->wreckFieldLifetimeHours()),
                $this->field('wreck_field_repair_max_hours', 'number', $settings->wreckFieldRepairMaxHours()),
                $this->field('wreck_field_repair_min_minutes', 'number', $settings->wreckFieldRepairMinMinutes()),
            ],
            'expeditions' => [
                $this->field('bonus_expedition_slots', 'number', $settings->bonusExpeditionSlots()),
                ...$this->group('rewards', [
                    $this->field('expedition_reward_multiplier_resources', 'decimal', $settings->expeditionRewardMultiplierResources()),
                    $this->field('expedition_reward_multiplier_ships', 'decimal', $settings->expeditionRewardMultiplierShips()),
                    $this->field('expedition_reward_multiplier_dark_matter', 'decimal', $settings->expeditionRewardMultiplierDarkMatter()),
                    $this->field('expedition_reward_multiplier_items', 'decimal', $settings->expeditionRewardMultiplierItems()),
                ]),
                ...$this->group('outcomes', [
                    $this->field('expedition_weight_nothing', 'decimal', $settings->expeditionWeightNothing()),
                    $this->field('expedition_weight_resources', 'decimal', $settings->expeditionWeightResources()),
                    $this->field('expedition_weight_ships', 'decimal', $settings->expeditionWeightShips()),
                    $this->field('expedition_weight_dark_matter', 'decimal', $settings->expeditionWeightDarkMatter()),
                    $this->field('expedition_weight_items', 'decimal', $settings->expeditionWeightItems()),
                    $this->field('expedition_weight_merchant', 'decimal', $settings->expeditionWeightMerchant()),
                    $this->field('expedition_weight_delay', 'decimal', $settings->expeditionWeightDelay()),
                    $this->field('expedition_weight_speedup', 'decimal', $settings->expeditionWeightSpeedup()),
                    $this->field('expedition_weight_pirates', 'decimal', $settings->expeditionWeightPirates()),
                    $this->field('expedition_weight_aliens', 'decimal', $settings->expeditionWeightAliens()),
                    $this->field('expedition_weight_black_hole', 'decimal', $settings->expeditionWeightBlackHole()),
                ]),
            ],
            'season' => [
                $this->field('season_days', 'count', $settings->seasonDays()),
                $this->field('season_merits_per_level', 'count', $settings->seasonMeritsPerLevel()),
            ],
            'platforms' => [
                $this->field('platform_regions', 'number', $settings->platformRegions()),
                $this->field('platform_days', 'count', $settings->platformDays()),
            ],
            'protection' => [
                $this->field('protection_points', 'number', $settings->protectionPoints()),
                $this->field('protection_ratio', 'count', $settings->protectionRatio()),
                $this->field('protection_points_late', 'number', $settings->protectionPointsLate()),
                $this->field('protection_ratio_late', 'count', $settings->protectionRatioLate()),
                $this->field('protection_lost_days', 'number', $settings->protectionLostDays()),
            ],
            'simulated' => [
                $this->field('simulated_players', 'number', $settings->simulatedPlayers()),
                $this->field('simulated_players_marked', 'switch', (int)$settings->simulatedPlayersMarked()),
            ],
            'world' => [
                $this->field('number_of_galaxies', 'choice', $settings->numberOfGalaxies(), $this->continents()),
                $this->field('systems_per_galaxy', 'count', $settings->systemsPerGalaxy()),
                $this->field('positions_per_system', 'count', $settings->positionsPerSystem()),
                $this->field('ignore_empty_systems_on', 'switch', $settings->ignoreEmptySystemsOn()),
                $this->field('ignore_inactive_systems_on', 'switch', $settings->ignoreInactiveSystemsOn()),
            ],
            'climates' => $this->climates(),
        ];
    }

    /**
     * Rules for the simple fields. The size of the world and the climates have rules of their own.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = [];
        foreach ($this->simpleFields() as $field) {
            $rules[$field['name']] = match ($field['type']) {
                'text' => ['nullable', 'string', 'max:20'],
                'switch' => ['nullable', 'boolean'],
                'choice' => ['nullable', 'in:' . implode(',', $field['options'] ?? [])],
                'count' => ['nullable', 'integer', 'min:1'],
                'decimal' => ['nullable', 'numeric', 'min:0'],
                default => ['nullable', 'integer', 'min:0'],
            };
        }

        return $rules;
    }

    /**
     * Saves the simple fields. Those that are not there keep their value.
     *
     * @param array<string, string|int|null> $values
     */
    public function save(array $values): void
    {
        foreach ($this->simpleFields() as ['name' => $name]) {
            if (isset($values[$name])) {
                $this->settings->set(self::STORED_AS[$name] ?? $name, $values[$name]);
            }
        }
    }

    /**
     * @return array<int, array{name: string, type: string, value: string|int|float, options?: array<int, int|string>}>
     */
    private function simpleFields(): array
    {
        $sections = $this->sections();
        unset($sections['climates']);

        return array_filter(array_merge(...array_values($sections)), fn (array $field): bool => !in_array($field['name'], ['number_of_galaxies', 'systems_per_galaxy', 'positions_per_system'], true));
    }

    /**
     * Climates repeat in a fixed pattern, so the split is only fair for multiples of it.
     *
     * @return array<int, int>
     */
    private function continents(): array
    {
        $pattern = count(config('climate.pattern'));

        return range($pattern, UniverseConstants::MAX_GALAXY_COUNT, $pattern);
    }

    /**
     * @return array<int, array{name: string, type: string, value: int, label: string, group: string}>
     */
    private function climates(): array
    {
        $fields = [];
        foreach (Climate::cases() as $climate) {
            foreach (ClimateEffect::cases() as $effect) {
                $fields[] = [
                    'name' => ClimateService::settingKey($climate, $effect),
                    'type' => 'percent',
                    'value' => $this->climates->percent($climate, $effect),
                    'label' => $effect->getName(),
                    'group' => $climate->getName(),
                ];
            }
        }

        return $fields;
    }

    /**
     * @param array<int, int|string>|null $options
     * @return array{name: string, type: string, value: string|int|float, options?: array<int, int|string>}
     */
    private function field(string $name, string $type, string|int|float $value, array|null $options = null): array
    {
        return ['name' => $name, 'type' => $type, 'value' => $value, ...($options === null ? [] : ['options' => $options])];
    }

    /**
     * @param array<int, array{name: string, type: string, value: string|int|float}> $fields
     * @return array<int, array{name: string, type: string, value: string|int|float, group: string}>
     */
    private function group(string $name, array $fields): array
    {
        return array_map(fn (array $field): array => [...$field, 'group' => __("t_admin.groups.{$name}")], $fields);
    }
}
