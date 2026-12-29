<?php

namespace OGame\Enums;

/**
 * Aspects of a base that its climate can raise or lower.
 */
enum ClimateEffect: string
{
    case Fuel = 'fuel';
    case Components = 'components';
    case Solar = 'solar';
    case Consumption = 'consumption';
    case Space = 'space';

    /**
     * Localized effect name.
     */
    public function getName(): string
    {
        return __('t_galaxy.climate.effect.' . $this->value);
    }
}
