<?php

namespace OGame\Enums;

/**
 * Great installation in the middle of a region, which its players repair together.
 */
enum InstallationType: string
{
    case Radar = 'radar';
    case OpenPitMine = 'open_pit_mine';
    case Fortress = 'fortress';
    case NuclearPlant = 'nuclear_plant';

    public function getName(): string
    {
        return __("t_interface.installations.{$this->value}.name");
    }

    /**
     * What it does for the bases of its region, in a sentence.
     */
    public function getDescription(string|null $mineral = null): string
    {
        return __("t_interface.installations.{$this->value}.description", ['mineral' => $mineral === null ? '' : mb_strtolower($this->mineralName($mineral))]);
    }

    /**
     * An effect in a few words, such as "+2 levels of Intelligence".
     */
    public function describeEffect(int $amount, string|null $mineral = null): string
    {
        return trans_choice("t_interface.installations.{$this->value}.effect", $amount, [
            'amount' => $amount,
            'mineral' => $mineral === null ? '' : mb_strtolower($this->mineralName($mineral)),
        ]);
    }

    private function mineralName(string $mineral): string
    {
        return __('t_interface.ui.' . ($mineral === 'metal' ? 'materials' : 'components'));
    }
}
