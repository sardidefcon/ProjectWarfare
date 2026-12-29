<?php

namespace OGame\Enums;

/**
 * Whose base it is for the player who looks at the region map. Decides its flag.
 */
enum BaseRelation: string
{
    case Own = 'own';
    case Ally = 'ally';
    case Neutral = 'neutral';

    public function getName(): string
    {
        return __("t_galaxy.map.relation.{$this->value}");
    }
}
