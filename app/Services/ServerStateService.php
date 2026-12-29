<?php

namespace OGame\Services;

use Exception;

/**
 * Describes to the interface how this server is set up.
 */
class ServerStateService
{
    public function __construct(private InterfaceStateService $interface, private SettingsService $settings, private BbCodeParserService $parser)
    {
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $settings = $this->settings;
        $regenerates = (bool)$settings->get('dark_matter_regen_enabled', 0);

        return [
            ...$this->interface->frame(),
            'server' => [
                'name' => $settings->universeName(),
                // Numbers are shown as they are, and true or false as yes or no.
                'sections' => [
                    'speeds' => [
                        'building' => 'x' . $settings->economySpeed(),
                        'research' => 'x' . $settings->researchSpeed(),
                        'war_fleets' => 'x' . $settings->fleetSpeedWar(),
                        'holding_fleets' => 'x' . $settings->fleetSpeedHolding(),
                        'peaceful_fleets' => 'x' . $settings->fleetSpeedPeaceful(),
                    ],
                    'world' => [
                        'continents' => $settings->numberOfGalaxies(),
                        'regions' => $settings->systemsPerGalaxy(),
                        'locations' => $settings->positionsPerSystem(),
                        'plots' => $settings->planetFieldsBonus(),
                        'skips_empty' => (bool)$settings->ignoreEmptySystemsOn(),
                        'skips_inactive' => (bool)$settings->ignoreInactiveSystemsOn(),
                    ],
                    'battles' => [
                        'joint_attacks' => (bool)$settings->allianceCombatSystemOn(),
                        'wreckage_ships' => $settings->debrisFieldFromShips() . '%',
                        'wreckage_defenses' => $settings->debrisFieldFromDefense() . '%',
                        'wreckage_fuel' => (bool)$settings->debrisFieldDeuteriumOn(),
                    ],
                    'influence' => [
                        'at_start' => $settings->darkMatterBonus(),
                        ...($regenerates ? [
                            'regenerated' => (int)$settings->get('dark_matter_regen_amount', 150000),
                            'every_days' => (int)round((int)$settings->get('dark_matter_regen_period', 604800) / 86400),
                        ] : []),
                    ],
                ],
                'rules' => $this->parser->parse($settings->rulesContent()),
                'legal' => $this->parser->parse($settings->legalContent()),
            ],
        ];
    }
}
