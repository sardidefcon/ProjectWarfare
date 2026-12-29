<?php

namespace OGame\Enums;

/**
 * Climate of a continent (galaxy). It decides the production, energy and space of its bases.
 */
enum Climate: string
{
    case Temperate = 'temperate';
    case Arid = 'arid';
    case Arctic = 'arctic';

    /**
     * Localized climate name.
     */
    public function getName(): string
    {
        return __('t_galaxy.climate.' . $this->value . '.name');
    }

    /**
     * Localized flavor description.
     */
    public function getDescription(): string
    {
        return __('t_galaxy.climate.' . $this->value . '.description');
    }
}
