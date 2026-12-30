<?php

namespace OGame\Models\Enums;

/**
 * Enum that represents the type of resources.
 */
enum ResourceType: string
{
    case Metal = 'metal';

    case Crystal = 'crystal';

    case Deuterium = 'deuterium';

    /**
     * Get the translation of the resource type.
     * @return string
     */
    public function getTranslation(): string
    {
        return match ($this) {
            self::Metal => __('t_interface.ui.materials'),
            self::Crystal => __('t_interface.ui.components'),
            self::Deuterium => __('t_interface.ui.fuel'),
        };
    }
}
