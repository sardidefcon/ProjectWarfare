/** Pictures of the objectives of the campaign. */

import { objectImage, picture } from './ui.js';

const IMAGES = {
    solar: objectImage('solar_plant'),
    mine: objectImage('metal_mine'),
    electronics: objectImage('crystal_mine'),
    refinery: objectImage('deuterium_synthesizer'),
    production: picture('electricity'),
    factory: objectImage('robot_factory'),
    laboratory: objectImage('research_lab'),
    research: objectImage('energy_technology'),
    storage: objectImage('metal_store'),
    arsenal: objectImage('shipyard'),
    defense: objectImage('rocket_launcher'),
    patrol: objectImage('light_fighter'),
    supply: objectImage('small_cargo'),
    drone: objectImage('espionage_probe'),
    map: picture('map'),
    scout: objectImage('espionage_technology'),
    report: picture('reports'),
    platform: picture('headers/platform'),
    battle: objectImage('weapon_technology'),
    salvage: objectImage('recycler'),
    recall: picture('headers/movement'),
    drill: picture('fleet'),
    expeditions: objectImage('astrophysics'),
    expedition: objectImage('pathfinder'),
    market: picture('market'),
    item: picture('items/kraken-bronze'),
    assault: objectImage('colony_ship'),
    climates: picture('headers/overview-normal'),
    base: picture('base'),
    resources: objectImage('large_cargo'),
    class: picture('classes/warrior'),
    alliance: picture('alliance'),
    comrade: picture('avatars/commander'),
    officers: picture('staff/everyone'),
};

export const objectiveImage = (key) => IMAGES[key];
