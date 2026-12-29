<?php

namespace OGame\GameConstants;

/**
 * Constants related to universe structure and coordinate limits.
 */
final class UniverseConstants
{
    /**
     * Minimum galaxy number.
     */
    public const int MIN_GALAXY = 1;

    /**
     * Minimum system number per galaxy.
     */
    public const int MIN_SYSTEM = 1;

    /**
     * Minimum planet position per system.
     */
    public const int MIN_PLANET_POSITION = 1;

    /**
     * Highest number of galaxies a server can be configured with.
     */
    public const int MAX_GALAXY_COUNT = 16;

    /**
     * Lowest number of systems per galaxy a server can be configured with.
     */
    public const int MIN_SYSTEM_COUNT = 10;

    /**
     * Lowest number of planet positions per system a server can be configured with.
     */
    public const int MIN_POSITION_COUNT = 5;

    /**
     * Highest number of systems per galaxy a server can be configured with.
     * For the size of the current server, use SettingsService::systemsPerGalaxy().
     */
    public const int MAX_SYSTEM_COUNT = 499;

    /**
     * Highest number of planet positions per system a server can be configured with.
     * For the size of the current server, use SettingsService::positionsPerSystem().
     */
    public const int MAX_PLANET_POSITION = 15;

    /**
     * The expedition position in a system.
     * This is the special position where expedition missions are sent.
     * It's one position beyond MAX_PLANET_POSITION, also on servers with fewer positions.
     */
    public const int EXPEDITION_POSITION = 16;
}
