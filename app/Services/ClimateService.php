<?php

namespace OGame\Services;

use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\GameConstants\UniverseConstants;
use OGame\Models\Planet\Coordinate;

/**
 * Derives climate, temperature and their effects from a coordinate.
 *
 * Nothing is stored per base, so changing the figures applies to existing bases right away.
 * The only exception is space, which is rolled once when a base is established.
 */
class ClimateService
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Climate of a continent (galaxy).
     */
    public function forContinent(int $galaxy): Climate
    {
        /** @var array<int, string> $pattern */
        $pattern = config('climate.pattern');
        $count = count($pattern);

        // Double modulo keeps the index positive for the continent "before" the first one.
        return Climate::from($pattern[(($galaxy - 1) % $count + $count) % $count]);
    }

    /**
     * Continents (galaxies) of this server that have the given climate.
     *
     * @return array<int, int>
     */
    public function continentsWith(Climate $climate): array
    {
        return array_values(array_filter(
            range(UniverseConstants::MIN_GALAXY, $this->settings->numberOfGalaxies()),
            fn (int $galaxy): bool => $this->forContinent($galaxy) === $climate
        ));
    }

    /**
     * Change caused by a climate, in percent (e.g. 30 or -20).
     */
    public function percent(Climate $climate, ClimateEffect $effect): int
    {
        return (int)$this->settings->get(
            self::settingKey($climate, $effect),
            (int)config("climate.effects.{$climate->value}.{$effect->value}")
        );
    }

    /**
     * Change caused by a climate as a multiplier (e.g. 1.3 or 0.8).
     */
    public function multiplier(Climate $climate, ClimateEffect $effect): float
    {
        return (100 + $this->percent($climate, $effect)) / 100;
    }

    /**
     * Key under which a server overrides an effect.
     */
    public static function settingKey(Climate $climate, ClimateEffect $effect): string
    {
        return "climate_{$climate->value}_{$effect->value}";
    }

    /**
     * Minimum and maximum temperature at a coordinate. All locations of a region share it.
     *
     * Temperate continents warm up towards their arid neighbour and cool down towards the
     * arctic one. Arid and arctic continents are at their most extreme in the middle.
     *
     * @return array{min: int, max: int}
     */
    public function temperatures(Coordinate $coordinate): array
    {
        $climate = $this->forContinent($coordinate->galaxy);
        [$lowest, $highest] = config("climate.temperatures.{$climate->value}");
        $spread = (int)config('climate.temperature_spread');

        $min = (int)round($lowest + $this->warmth($climate, $coordinate) * ($highest - $spread - $lowest));

        return ['min' => $min, 'max' => $min + $spread];
    }

    /**
     * How warm a region is within its climate, from 0 (coldest) to 1 (warmest).
     */
    private function warmth(Climate $climate, Coordinate $coordinate): float
    {
        $lastRegion = $this->settings->systemsPerGalaxy();
        $progress = $lastRegion > 1 ? ($coordinate->system - 1) / ($lastRegion - 1) : 0.5;
        $progress = max(0.0, min(1.0, $progress));

        // 0 at both borders of the continent, 1 in the middle.
        $interior = 1 - abs(2 * $progress - 1);

        return match ($climate) {
            Climate::Arid => $interior,
            Climate::Arctic => 1 - $interior,
            Climate::Temperate => $this->forContinent($coordinate->galaxy + 1) === Climate::Arid ? $progress : 1 - $progress,
        };
    }

    /**
     * Summary of what a climate changes, e.g. "Fuel +30%, Components -20%".
     */
    public function summary(Climate $climate): string
    {
        $parts = [];
        foreach (ClimateEffect::cases() as $effect) {
            $percent = $this->percent($climate, $effect);
            if ($percent !== 0) {
                $parts[] = sprintf('%s %+d%%', $effect->getName(), $percent);
            }
        }

        return implode(', ', $parts);
    }
}
