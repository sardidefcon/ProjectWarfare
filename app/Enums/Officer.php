<?php

namespace OGame\Enums;

enum Officer: string
{
    case Commander = 'commander';
    case Admiral = 'admiral';
    case Engineer = 'engineer';
    case Geologist = 'geologist';
    case Technocrat = 'technocrat';

    public function getName(): string
    {
        return __("t_interface.staff.officers.{$this->value}.name");
    }
}
