<?php

/*
| What players win to show to others, by kind, in the order it is shown. None of it changes the game.
|
| Portraits are images of public/img/interface/avatars, besides those of config/avatars.php, which are free.
| The others are images of the folders frames, emblems and flags next to it. Their names are in t_interface.php ('looks') and those of
| the portraits in t_commander.php.
*/
return [
    'avatar' => ['diver', 'welder', 'arctic', 'pilot', 'marine', 'submariner', 'raider', 'admiral'],
    'frame' => ['steel', 'brass', 'tide', 'gold'],
    'title' => ['tide_watcher', 'wave_breaker', 'platform_hunter', 'harbor_ghost', 'tide_scourge', 'tide_survivor'],
    'emblem' => ['anchor', 'lighthouse', 'trident', 'torpedo', 'compass'],
    'flag' => ['coast', 'storm', 'fire', 'gold'],

    // Portraits that move: they also have the images NAME-live and NAME-live-small.
    'animated' => ['raider', 'admiral'],
];
