<?php

namespace OGame\Services;

/**
 * The pirates who defend an oil platform, for battles and reconnaissance.
 */
class BlackTidePlayerService extends NPCPlayerService
{
    /** Pirates have a negative id instead of an account. */
    public const int ID = -3;

    public function __construct(private int $research, private int $reconnaissance)
    {
        parent::__construct('black_tide', $research, $research, $research);
    }

    public function getId(): int
    {
        return self::ID;
    }

    public function getUsername(bool $formatted = true): string
    {
        return __('t_interface.platforms.pirates');
    }

    public function getResearchLevel(string $machine_name): int
    {
        return $machine_name === 'espionage_technology' ? $this->reconnaissance : parent::getResearchLevel($machine_name);
    }

    /**
     * @return array<string, int>
     */
    public function getResearchArray(): array
    {
        return array_filter([
            'espionage_technology' => $this->reconnaissance,
            'weapon_technology' => $this->research,
            'shielding_technology' => $this->research,
            'armor_technology' => $this->research,
        ]);
    }
}
