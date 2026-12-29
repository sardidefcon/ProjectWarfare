<?php

namespace OGame\Enums;

/**
 * How developed a location looks on the region map.
 */
enum BaseStage: string
{
    case Free = 'free';
    case Camp = 'camp';
    case Developing = 'developing';
    case Complete = 'complete';

    public function getName(): string
    {
        return __("t_galaxy.map.stage.{$this->value}");
    }
}
