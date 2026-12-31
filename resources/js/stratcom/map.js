/** The map: the world, the chart of each continent, and each region as a landscape with its bases. */

import { ask } from './api.js';
import { WIDE } from './base.js';
import { aboutRegion, goToRegion, loadChart, markChart, mountChart, showChart, uncover, zoom } from './chart.js';
import { closeDossier, dossier, drawDossier, openDossier, register } from './dossiers.js';
import { duration, escape, number, short } from './format.js';
import { INSTALLATION_ICONS, placeName, RELATION_ICONS } from './frame.js';
import { ABSENCES, absenceMark, card } from './looks.js';
import { seen } from './news.js';
import { send } from './orders.js';
import { centerScene, drawScreen, patch } from './scene.js';
import { now, RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, heading, icon, line, link, photo, picture, pips, progress, resourceRow, stepper, timeLeft, toast } from './ui.js';

const BASE = 1;
const DEBRIS = 2;
const OUTPOST = 3;
const PLATFORM = 5;

/** Stands for a location of the region on the chart, as the installation is in the middle. */
const INLAND = 0;

const TRANSPORT = 3;
const ATTACK = 1;
const DEPLOYMENT = 4;
const JOINT_DEFENSE = 5;
const RECON = 6;
const SETTLE = 7;
const SALVAGE = 8;
const OUTPOST_STRIKE = 9;
const EXPEDITION = 15;

/** Seconds until the region or the bases of a continent are asked for again. */
const REGION_LASTS = 60;

const LIST_KEY = 'stratcom.map-list';
const FILTER_KEY = 'stratcom.map-hidden';

/** Lines of the list of a continent, which can have thousands of bases. */
const LINES = 60;

const { world } = store.state;
let { region } = store.state;
let regionReceived = now();
let baseId = store.state.base.id;

const view = { screen: region ? 'region' : 'world', list: Boolean(localStorage.getItem(LIST_KEY)) };

/** The continent on the chart. What is chosen is a region, or a base if it has a location. */
const continent = {
    number: region?.galaxy ?? 1,
    chart: null,
    bases: [],
    /** Platforms of the pirates, and wreckage where there was one. */
    sites: [],
    installations: [],
    received: 0,
    chosen: null,
    lines: LINES,
    hidden: new Set((localStorage.getItem(FILTER_KEY) ?? '').split(' ').filter(Boolean)),
};

/* ---------- region ---------- */

const continentOf = (galaxy) => world.continents[galaxy - 1];
const coordinates = (position) => `${region.galaxy}:${region.system}:${position}`;

/**
 * What there is at a location. The server describes it in the terms of the old map: a row with
 * a base, its debris field and its outpost, all of them called planets.
 */
function locationAt(position) {
    const row = region.galaxyContent.find((item) => item.position === position);
    const drawing = region.map.locations.find((item) => item.position === position);
    const bodies = [row?.planets ?? []].flat();
    const body = (type) => bodies.find(({ planetType }) => planetType === type) ?? null;
    const base = body(BASE);

    return {
        position,
        row,
        base: base && !base.isDestroyed ? base : null,
        destroyed: Boolean(base?.isDestroyed),
        debris: body(DEBRIS),
        outpost: body(OUTPOST)?.isDestroyed ? null : body(OUTPOST),
        player: row?.player ?? {},
        actions: row?.actions ?? {},
        relation: drawing?.relation ?? (base && !base.isDestroyed ? 'neutral' : 'free'),
        isCurrent: Boolean(base) && base.planetId === region.currentPlanetId,
        reserved: Boolean(region.reservedPositions[position]),
    };
}

const locations = () => Array.from({ length: world.locations }, (_, index) => locationAt(index + 1));

/** Name of a location, for its flag and its dossier. */
const nameOf = ({ base, destroyed, reserved }) => (base ? escape(base.planetName) : destroyed ? t('ruins') : reserved ? t('reserved') : t('free_location'));

const missionUrl = (position, type, mission) => {
    const query = new URLSearchParams({ galaxy: region.galaxy, system: region.system, position, type, mission });

    return `${urls.fleet}?${query}`;
};

const target = (position, type = BASE) => ({ galaxy: region.galaxy, system: region.system, position, type });

/** Why a player is marked: away, or protected from this one. */
const standing = ({ absence, isNewbie, isProtected }) => absence ?? (isNewbie || isProtected ? 'protected' : null);

/** Whether the player has any reason not to expect a defense, or cannot be attacked at all. */
function statusOf({ absence, isNewbie, isStrong, isOutlaw, isBanned, isAdmin }) {
    const found = Object.entries({ isAdmin, isBanned, isNewbie, isStrong, isOutlaw }).filter(([, value]) => value).map(([name]) => t(`status.${name}`));

    return absence ? [t(`absence.${absence}`), ...found] : found;
}

async function loadRegion(galaxy, system) {
    const number = ((galaxy - 1 + world.continents.length) % world.continents.length) + 1;
    const regionNumber = ((system - 1 + world.regions) % world.regions) + 1;

    try {
        const { system: answer } = await ask(urls.region, { galaxy: number, system: regionNumber });
        const moved = answer.galaxy !== region?.galaxy || answer.system !== region?.system;
        region = answer;
        regionReceived = now();
        if (moved && dossier.name) closeDossier();
        remember();
        draw();
        if (dossier.name) drawDossier();
        return true;
    } catch (error) {
        toast(error.message);
        return false;
    }
}

/** Keeps the place in the address, so that the page opens there again. */
function remember() {
    const place = view.screen === 'continent' ? { continent: continent.number } : region ? { galaxy: region.galaxy, system: region.system } : {};
    history.replaceState(null, '', `${urls.map}?${new URLSearchParams(place)}`);
}

const reload = () => region && loadRegion(region.galaxy, region.system);

/* ---------- continent ---------- */

const regionsApart = (a, b) => Math.min(Math.abs(a - b), world.regions - Math.abs(a - b));

/** The base of the player on this continent that is nearest to a region. */
function nearestOwn(number, galaxy = continent.number) {
    return continentOf(galaxy).bases
        .filter(({ region: own }) => own <= world.regions)
        .map(({ name, region: own }) => ({ name, region: own, distance: regionsApart(own, number) }))
        .sort((a, b) => a.distance - b.distance)[0] ?? null;
}

const awayText = (distance) => (distance ? t(distance === 1 ? 'region_away' : 'regions_away', { count: distance }) : t('your_region'));

/** How a base of somebody else is filtered: by why its player is away, if they are. */
const STATES = ['active', ...Object.keys(ABSENCES)];
const stateIn = (base) => standing(base) ?? 'active';

const showsSites = () => !continent.hidden.has('pirate');

const showsInstallations = () => !continent.hidden.has('installation');

/** What the filters leave. Wreckage goes with the platforms, although its level is no longer known. */
const shownPlaces = () => [
    ...continent.bases.filter((base) => !continent.hidden.has(base.relation) && (base.relation !== 'neutral' || !continent.hidden.has(`state-${stateIn(base)}`))),
    ...(showsSites() ? continent.sites.filter(({ level }) => !continent.hidden.has(`level-${level}`)) : []),
    ...(showsInstallations() ? continent.installations.filter(({ type }) => !continent.hidden.has(`type-${type}`)) : []),
];

const basesIn = (number) => continent.bases.filter((base) => base.region === number);

const installationIn = (number) => continent.installations.find((installation) => installation.region === number);

const siteIn = (number) => continent.sites.find((site) => site.region === number);

const drawMarks = () => markChart({ bases: shownPlaces(), nearest: nearestOwn, chosen: continent.chosen });

const ownerOf = ({ relation, owner, alliance }) => (relation === 'own' ? t('yours') : `${escape(owner)}${alliance ? ` [${escape(alliance)}]` : ''}`);

const platformName = (level) => t('platform_level', { level });

/** What an installation does for the bases of its region, or in what state it is. */
const stateOf = ({ level, effect, worksEnd }) => [
    level ? effect : t('in_ruins'), worksEnd > now() ? t('works_until', { level: level + 1, time: timeLeft(worksEnd) }) : '',
].filter(Boolean).join(' · ');

const iconOf = ({ relation, type }) => icon(INSTALLATION_ICONS[type] ?? RELATION_ICONS[relation]);

/** Coordinates of a place of the chart. An installation belongs to its whole region. */
const addressOf = ({ region: number, location }) => `${continent.number}:${number}${location === INLAND ? '' : `:${location}`}`;

/** Who has a place of the chart, or how long it will be there. */
const holderOf = (place) => (place.relation === 'pirate' ? t('leaves_after', { time: timeLeft(place.expiresAt) })
    : place.relation === 'wreck' ? t('for_anyone') : place.relation === 'installation' ? stateOf(place) : ownerOf(place));

/** Platforms and wreckage off the coast of a continent, as if they were bases. */
function sitesFrom(platforms, wreckage) {
    const standing = platforms.map((platform) => ({ ...platform, relation: 'pirate', name: platformName(platform.level), wreckage: wreckage[platform.region] ?? 0 }));
    const lost = Object.entries(wreckage).filter(([number]) => !platforms.some((platform) => platform.region === Number(number)))
        .map(([number, amount]) => ({ relation: 'wreck', name: t('debris'), region: Number(number), location: world.platform, wreckage: amount }));

    return [...standing, ...lost];
}

/** Asks who lives on the continent. The answer to an old question is of no use. */
async function loadBases() {
    const { number } = continent;
    continent.received = now();
    const { bases, platforms, wreckage, installations } = await ask(urls.continent, { continent: number }, { method: 'GET' });
    if (number !== continent.number) return;

    continent.bases = bases;
    continent.sites = sitesFrom(platforms, wreckage);
    continent.installations = installations.map((installation) => ({ ...installation, relation: 'installation', location: INLAND }));
    drawMarks();
    draw();
}

/** The campaign asks the player to compare climates. A world with a single one has nothing to compare. */
function lookAtClimate(number) {
    const own = continentOf(Number(store.state.base.coordinates.split(':')[0]))?.climateName;
    if (continentOf(number).climateName !== own || world.continents.every(({ climateName }) => climateName === own)) seen('climates');
}

async function openContinent(number, focus = null) {
    if (!region) {
        toast(t('map_vacation'));
        return;
    }

    const isNew = continent.number !== number || !continent.chart;
    if (isNew) Object.assign(continent, { number, chart: null, bases: [], sites: [], installations: [], chosen: null, lines: LINES });
    view.screen = 'continent';
    closeDossier();
    remember();
    draw();

    try {
        const reading = loadChart(continentOf(number).chart, world.regions);
        await (isNew || now() - continent.received > REGION_LASTS ? Promise.all([loadBases(), reading]) : reading);
        const chart = await reading;
        if (continent.number !== number) return;

        continent.chart = chart;
        draw();
        showChart(chart, focus ?? continentOf(number).bases[0]?.region);
        drawMarks();
    } catch (error) {
        toast(error.message || t('offline'));
    }
}

/** While a base is on its way from the server, it is chosen but its dossier is not open yet. */
let isChoosing = false;

/** Goes to a region on the chart. With a location, its base opens with everything that can be done there. */
async function choose(number, location = null) {
    if (!continent.chart) return;

    continent.chosen = { region: number, location };
    drawMarks();
    isChoosing = true;
    const isKnown = location === null || await loadRegion(continent.number, number);
    isChoosing = false;
    if (!isKnown) return;
    if (view.screen !== 'continent' || continent.chosen?.region !== number || continent.chosen.location !== location) return;

    if (view.list && !WIDE.matches) view.list = false;
    if (location === INLAND) openDossier('installation');
    else if (location) openDossier('plot', location);
    else openDossier('shore', number);
    draw();
    drawMarks();
    goToRegion(number, { near: true });
}

const chartHandlers = {
    base: (base) => choose(base.region, base.location),
    region: (number) => choose(number),
    nothing() {
        if (dossier.name) closeDossier();
        draw();
    },
    /** What the mouse is over. */
    describe({ bases, region: number }) {
        const own = nearestOwn(number ?? bases[0].region);
        const away = own ? awayText(own.distance) : '';
        if (bases?.length > 1) return `${t({ pirate: 'platforms_here', wreck: 'wrecks_here', installation: 'installations_here' }[bases[0].relation] ?? 'bases_here', { count: bases.length })}<small>${t('tap_to_enlarge')}</small>`;
        if (bases) return `${escape(bases[0].name)}${absenceMark(standing(bases[0]))}<small>${[holderOf(bases[0]), away].filter(Boolean).join(' · ')}</small>`;

        const { length } = basesIn(number);
        return `${t('region_at', { coordinates: `${continent.number}:${number}` })}<small>${[length ? t(length > 1 ? 'bases_here' : 'base_here', { count: length }) : '', away].filter(Boolean).join(' · ')}</small>`;
    },
};

/* ---------- screens ---------- */

const TABS = { world: 'world', continent: 'continent_tab', region: 'region' };

const tabs = () => `<div class="seg">${Object.entries(TABS).map(([name, label]) => button('screen', t(label), {
    value: name, style: 'plate', 'aria-pressed': view.screen === name ? 'true' : 'false',
})).join('')}</div>`;

const compass = () => `<div class="seg compass">${button('step-region', icon('chevron-left'), { value: -1, style: 'plate', 'aria-label': t('previous_region') })}
    ${button('dossier', `<b>${region.galaxy}:${region.system}</b><small>${continentOf(region.galaxy).climateName}</small>`, { value: 'goto', style: 'plate where-to', 'aria-label': t('go_to_region') })}
    ${button('step-region', icon('chevron-right'), { value: 1, style: 'plate', 'aria-label': t('next_region') })}</div>`;

const continentSteps = () => `<div class="seg compass">${button('step-continent', icon('chevron-left'), { value: -1, style: 'plate', 'aria-label': t('previous_continent') })}
    ${button('dossier', `<b>${t('continent', { number: continent.number })}</b><small>${continentOf(continent.number).climateName}</small>`, { value: `continent:${continent.number}`, style: 'plate where-to' })}
    ${button('step-continent', icon('chevron-right'), { value: 1, style: 'plate', 'aria-label': t('next_continent') })}</div>`;

const FILTERS = { own: 'your_bases', ally: 'allies', neutral: 'others', pirate: 'platforms', installation: 'installations' };

const filters = () => `<div class="chips" role="group" aria-label="${t('chart_shows')}">${Object.entries(FILTERS).map(([relation, label]) => button('filter',
    `<i>${icon(RELATION_ICONS[relation])}</i><span>${t(label)}</span><b>${number([...continent.bases, ...continent.sites, ...continent.installations].filter((place) => place.relation === relation).length)}</b>`, {
        value: relation, style: `plate chip r-${relation}`, 'aria-pressed': continent.hidden.has(relation) ? 'false' : 'true', 'aria-label': t(label),
    })).join('')}</div>`;

const chartTools = () => `<div class="chart-tools">
    ${button('dossier', icon('search'), { value: 'goto', style: 'plate sq', 'aria-label': t('go_to_region'), title: t('go_to_region') })}
    ${continentOf(continent.number).bases.length ? button('own-base', icon('current-location'), { style: 'plate sq', 'aria-label': t('to_my_base'), title: t('to_my_base') }) : ''}
    ${button('zoom', icon('plus'), { value: 1.7, style: 'plate sq', 'aria-label': t('enlarge') })}
    ${button('zoom', icon('minus'), { value: 1 / 1.7, style: 'plate sq', 'aria-label': t('reduce') })}</div>`;

/** What can be won at a platform or salvaged from its remains. */
const prizes = ({ fuel, influence, wreckage }) => [
    fuel ? `<span><img src="${picture('fuel')}" alt="${t('fuel')}">${short(fuel)}</span>` : '',
    influence ? `<span><img src="${picture('influence')}" alt="${t('influence')}">${short(influence)}</span>` : '',
    wreckage ? `<span class="wreck">${icon('package')}${short(wreckage)}</span>` : '',
].join('');

function continentLine({ distance, ...place }) {
    const { name, region: system, location } = place;
    const isChosen = continent.chosen?.region === system && continent.chosen.location === location;
    const { relation, level } = place;

    return `<div class="line spot-line r-${relation} ${isChosen ? 'busy' : ''}">${button('locate', `<i>${iconOf(place)}</i>
        <span class="tx"><b>${escape(name)}${absenceMark(standing(place))}${level ? pips(level) : ''}</b><small>${addressOf(place)} · ${holderOf(place)}</small><span class="rs">${prizes(place)}</span></span>
        ${relation !== 'own' && distance !== null ? `<small class="away">${awayText(distance)}</small>` : ''}`, { value: `${continent.number}:${system}:${location}`, style: 'g' })}</div>`;
}

const LEVELS = [1, 2, 3, 4, 5];

const levels = () => `<div class="levels" role="group" aria-label="${t('platform_levels')}"><span>${t('platform_levels')}</span>${LEVELS.map((level) => button('filter', level, {
    value: `level-${level}`, style: 'plate sq', 'aria-pressed': continent.hidden.has(`level-${level}`) ? 'false' : 'true', 'aria-label': platformName(level),
})).join('')}</div>`;

/** Among the bases of others, those whose player is there and those who are away for each reason. */
const states = () => `<div class="levels r-neutral" role="group" aria-label="${t('player_states')}"><span>${t('player_states')}</span>${STATES.map((state) => button('filter', state === 'active' ? icon('user') : absenceMark(state), {
    value: `state-${state}`, style: 'plate sq', 'aria-pressed': continent.hidden.has(`state-${state}`) ? 'false' : 'true', 'aria-label': t(`absence.${state}`), title: t(`absence.${state}`),
})).join('')}</div>`;

const installationTypes = () => {
    const names = new Map(continent.installations.map(({ type, name }) => [type, name]));

    return `<div class="levels r-installation" role="group" aria-label="${t('installation_types')}"><span>${t('installation_types')}</span>${Object.keys(INSTALLATION_ICONS).filter((type) => names.has(type)).map((type) => button('filter', icon(INSTALLATION_ICONS[type]), {
        value: `type-${type}`, style: 'plate sq', 'aria-pressed': continent.hidden.has(`type-${type}`) ? 'false' : 'true', 'aria-label': names.get(type), title: names.get(type),
    })).join('')}</div>`;
};

function continentList() {
    const places = shownPlaces().map((place) => ({ ...place, distance: nearestOwn(place.region)?.distance ?? null }));
    const isByDistance = places.some(({ distance }) => distance !== null);
    const isAtSea = ({ relation }) => ['pirate', 'wreck'].includes(relation);
    places.sort((a, b) => (b.relation === 'own') - (a.relation === 'own') || a.distance - b.distance || isAtSea(b) - isAtSea(a) || a.region - b.region || a.location - b.location);
    const left = places.length - continent.lines;
    const summary = places.length === 1 ? t('place_here') : places.length ? t(isByDistance ? 'places_by_distance' : 'places_by_region', { count: number(places.length) }) : continent.chart ? t('nothing_shown') : t('chart_opening');

    const hasAbsent = !continent.hidden.has('neutral') && continent.bases.some(({ relation, absence }) => relation === 'neutral' && absence);

    return `${hasAbsent ? states() : ''}${showsSites() && continent.sites.length ? levels() : ''}${showsInstallations() && continent.installations.length ? installationTypes() : ''}<p class="summary">${summary}</p>${places.slice(0, continent.lines).map(continentLine).join('')}
        ${left > 0 ? button('more-lines', t('show_more', { count: number(left) }), { style: 'plate' }) : ''}`;
}

const flag = (relation, text, name = RELATION_ICONS[relation]) => `<span class="flag"><i>${icon(name)}</i>${text}</span>`;

/** The platform of the pirates in the waters of the region, or the wreckage where it was. */
function offshore() {
    const { platform, offshore: { src, left, top, width, label } } = region;
    const { debris } = locationAt(world.platform);
    const box = `left:${left}%;top:${top}%;width:${width}%`;
    const place = t('location', { coordinates: coordinates(world.platform) });
    if (!platform) {
        return debris ? button('plot', flag('wreck', `${t('debris')} ${short(salvageOf(debris))}`), {
            value: world.platform, style: 'mark r-wreck', css: `left:${label.left}%;top:${top + width * 2}%`, 'aria-label': `${place}, ${t('debris')}`,
        }) : '';
    }

    const { level } = platform;

    return `<img src="${src}" alt="" style="${box};z-index:${Math.round(top)}">
        <button type="button" class="plot rig" tabindex="-1" aria-hidden="true" data-action="plot" data-value="${world.platform}" style="${box}"></button>
        ${button('plot', flag('pirate', `<span>${t('pirates')}${pips(level)}</span>${debris ? icon('package') : ''}`), {
        value: world.platform, style: 'mark tall r-pirate', css: `left:${label.left}%;top:${label.top}%`,
        'aria-label': `${place}, ${platformName(level)}`,
    })}`;
}

/** The great installation in the middle of the region. Where there is none, its picture is only landscape. */
function inland() {
    const { installation, map: { installation: place } } = region;
    if (!installation) return '';

    const { area, label } = place;
    const { name, type, level } = installation;

    return `<button type="button" class="plot" tabindex="-1" aria-hidden="true" data-action="installation" style="left:${area.left}%;top:${area.top}%;width:${area.width}%;height:${area.height}%"></button>
        ${button('installation', flag('installation', `<span>${name}${pips(level)}</span>`, INSTALLATION_ICONS[type]), {
        style: 'mark tall r-installation', css: `left:${label.left}%;top:${label.top}%;--foot:${area.top + area.height}%`, 'aria-label': `${name}, ${level ? t('level', { level }) : t('in_ruins')}`,
    })}`;
}

function landscape() {
    const { landscape: halves, locations: drawings } = region.map;
    const art = drawings.flatMap(({ area, pieces }) => pieces.map(({ src, left, top, width }) =>
        `<img src="${src}" alt="" style="left:${left}%;top:${top}%;width:${width}%;z-index:${Math.round(area.top)}">`)).join('');

    const plots = drawings.map(({ position, area, label }) => {
        const place = locationAt(position);
        const extras = `${place.base ? absenceMark(standing(place.player)) : ''}${place.debris ? icon('package') : ''}${place.outpost ? icon('anchor') : ''}`;

        return `<button type="button" class="plot" tabindex="-1" aria-hidden="true" data-action="plot" data-value="${position}" style="left:${area.left}%;top:${area.top}%;width:${area.width}%;height:${area.height}%"></button>
            ${button('plot', flag(place.relation, `${nameOf(place)}${extras}`), {
        value: position,
        style: `mark r-${place.relation} ${place.isCurrent ? 'current' : ''}`,
        css: `left:${label.left}%;top:${label.top}%`,
        'aria-label': [t('location', { coordinates: coordinates(position) }), nameOf(place), place.base && standing(place.player) ? t(`absence.${standing(place.player)}`) : ''].filter(Boolean).join(', '),
    })}`;
    }).join('');

    const own = drawings.find(({ relation }) => relation === 'own');
    const focus = own ? (own.area.left + own.area.width / 2) / 100 : 0.25;

    return `<div class="pan" data-focus="${focus}"><div class="scene land" data-ratio="4">
        <img src="${halves[0]}" alt="" style="left:0;top:0;width:50.02%;height:100%"><img src="${halves[1]}" alt="" style="left:50%;top:0;width:50%;height:100%">${art}${plots}${inland()}${offshore()}</div></div>`;
}

function row(place) {
    const { position, player, relation, debris, outpost, actions: can, row: { player: { actions: links } } } = place;
    const isForeign = place.base && relation !== 'own';
    const owner = isForeign ? `${escape(player.playerName)}${player.allianceTag ? ` [${escape(player.allianceTag)}]` : ''}` : place.base ? t('yours') : '';
    const rank = isForeign && links?.highscore?.available ? t('rank', { rank: number(links.highscore.rank) }) : '';
    const details = [owner, rank, ...(place.base ? statusOf(player) : [])].filter(Boolean).join(' · ');
    const extras = `${debris ? `<span class="wreck">${icon('package')}${short(salvageOf(debris))}</span>` : ''}${outpost ? `<span>${icon('anchor')}${t('outpost')}</span>` : ''}`;
    const quick = isForeign && can.canEspionage
        ? button('spy', icon('eye'), { value: `${position}:${BASE}`, style: 'plate sq', 'aria-label': `${t('missions.6')}: ${nameOf(place)}`, title: t('missions.6') }) : '';

    return `<div class="line spot-line r-${relation} ${place.isCurrent ? 'busy' : ''} ${place.base ? '' : 'none'}">
        ${button('plot', `<b class="nr">${position}</b><i>${icon(RELATION_ICONS[relation])}</i><span class="tx"><b>${nameOf(place)}${place.base ? absenceMark(standing(player)) : ''}</b>${details ? `<small>${details}</small>` : ''}<span class="rs">${extras}</span></span>`, { value: position, style: 'g' })}
        <div class="end">${quick}</div></div>`;
}

const salvageOf = ({ resources }) => Object.values(resources).reduce((sum, { amount }) => sum + amount, 0);

function openSea() {
    const debris = locationAt(world.expedition).debris;

    return `<div class="line spot-line r-free">
        ${button('plot', `<b class="nr">${world.expedition}</b><i>${icon('ship')}</i><span class="tx"><b>${t('open_sea')}</b><small>${t('expeditions')}</small>${debris ? `<span class="rs"><span class="wreck">${icon('package')}${short(salvageOf(debris))}</span></span>` : ''}</span>`, { value: world.expedition, style: 'g' })}
        <div class="end">${link(missionUrl(world.expedition, BASE, EXPEDITION), icon('send'), { style: 'plate sq', 'aria-label': t('missions.15'), title: t('missions.15') })}</div></div>`;
}

/** The waters beyond, where there is a platform or what is left of one. */
function beyond() {
    const { platform } = region;
    const { debris } = locationAt(world.platform);
    if (!platform && !debris) return '';

    const details = platform ? `${t('pirates')} · ${holderOf({ ...platform, relation: 'pirate' })}` : t('for_anyone');
    const relation = platform ? 'pirate' : 'wreck';
    const spy = platform ? button('spy', icon('eye'), { value: `${world.platform}:${PLATFORM}`, style: 'plate sq', 'aria-label': `${t('missions.6')}: ${platformName(platform.level)}`, title: t('missions.6'), disabled: !region.availableProbes || !region.canFly }) : '';

    return `<div class="line spot-line r-${relation}">
        ${button('plot', `<b class="nr">${world.platform}</b><i>${icon(RELATION_ICONS[relation])}</i><span class="tx"><b>${platform ? `${platformName(platform.level)}${pips(platform.level)}` : t('debris')}</b><small>${details}</small>
        <span class="rs">${prizes({ ...platform, wreckage: debris ? salvageOf(debris) : 0 })}</span></span>`, { value: world.platform, style: 'g' })}
        <div class="end">${spy}</div></div>`;
}

function installationRow() {
    const { installation } = region;
    if (!installation) return '';

    return `<div class="line spot-line r-installation">${button('installation', `<b class="nr"></b><i>${icon(INSTALLATION_ICONS[installation.type])}</i>
        <span class="tx"><b>${installation.name}${pips(installation.level)}</b><small>${stateOf(installation)}</small></span>`, { style: 'g' })}</div>`;
}

const regionList = () => `${installationRow()}${locations().map(row).join('')}${openSea()}${beyond()}`;

function continentRow({ number: count, climateName, image, bases, temperature }) {
    return `<div class="line ${bases.length ? 'busy' : ''}">${button('locate', `<img src="${image}" alt=""><b class="q">${count}</b>
        <span class="tx"><b>${t('continent', { number: count })}</b><small>${climateName}, ${temperature[0]} – ${temperature[1]} °C</small>
        <span class="rs">${bases.map(({ name }) => `<span>${icon('flag')}${escape(name)}</span>`).join('')}</span></span>`, { value: count, style: 'g' })}</div>`;
}

const worldList = () => world.continents.map(continentRow).join('');

function globe() {
    const marks = world.continents.map(({ number: count, climateName, place: [left, top], bases }) => button('locate', flag(bases.length ? 'own' : 'climate',
        `<span>${t('continent', { number: count })}<small>${bases.length ? t(bases.length > 1 ? 'bases_here' : 'base_here', { count: bases.length }) : climateName}</small></span>`), {
        value: count, style: `mark tall ${bases.length ? 'r-own' : 'r-climate'}`, css: `left:${left}%;top:${top}%`,
    })).join('');

    return `<div class="pan" data-focus="${continentOf(region?.galaxy ?? 1).place[0] / 100}"><div class="scene" data-ratio="1.7778">
        <img src="${world.painting}" alt="" style="inset:0;width:100%;height:100%">${marks}</div></div>`;
}

/** The canvas of the chart goes in here. */
const chartFrame = () => `<div class="chart"><p>${t('chart_opening')}</p></div>${chartTools()}`;

function markup() {
    const isWorld = view.screen === 'world' || !region;
    const isContinent = !isWorld && view.screen === 'continent';
    const list = isWorld ? worldList : isContinent ? continentList : regionList;
    const painting = isWorld ? (world.painting ? globe : null) : isContinent ? chartFrame : landscape;
    const nav = isWorld ? '' : isContinent ? `${continentSteps()}${filters()}` : compass();
    const notice = region ? '' : `<p class="nothing">${t('map_vacation')}</p>`;

    if (WIDE.matches && painting) {
        return `<section class="panel" aria-label="${t('list')}"><div class="cap">${tabs()}</div><div class="cap ${isContinent ? 'wrap' : ''}">${nav}${notice}</div><div class="lines">${list()}</div></section>${painting()}`;
    }

    const asList = view.list || !painting;
    const toggle = painting ? button('toggle-list', `${icon(view.list ? 'photo' : 'list')}<span>${t(view.list ? 'scene' : 'list')}</span>`, {
        style: 'plate sq', 'aria-label': t(view.list ? 'show_scene' : 'show_list'),
    }) : '';

    return `${asList ? `<div class="room zone map ${isContinent ? 'with-filters' : ''}"><div class="stack">${notice}${list()}</div></div>` : painting()}
        <div class="over map-over">${tabs()}${nav}${toggle}</div>`;
}

export function draw() {
    const place = view.screen === 'region' && region ? `${region.galaxy}:${region.system}` : view.screen === 'continent' ? continent.number : '';
    const key = [view.screen, view.list, WIDE.matches, place].join();
    const root = $('#sc-base');

    if (view.screen !== 'continent' || !region) {
        drawScreen(root, key, markup());
        return;
    }

    if (!dossier.name && continent.chosen && !isChoosing) {
        continent.chosen = null;
        drawMarks();
        uncover();
    }

    // The chart stays in its place while the lists around it change.
    const chart = $('.chart', root);
    if (chart?.dataset.for !== key) {
        drawScreen(root, key, markup());
        const frame = $('.chart', root);
        if (frame) {
            frame.dataset.for = key;
            if (continent.chart) mountChart(frame, chartHandlers);
        }
        return;
    }

    const fresh = document.createElement('div');
    fresh.innerHTML = markup();
    ['.panel', '.map-over', '.chart-tools'].forEach((part) => {
        const [old, current] = [$(part, root), $(part, fresh)];
        if (old && current) patch(old, current.innerHTML);
    });
    if (continent.chart && !$('canvas', chart)) mountChart(chart, chartHandlers);
}

/* ---------- what the player does ---------- */

const positionOf = (value) => value.split(':').map(Number);

export const actions = {
    screen(name) {
        if (name !== 'world' && !region) {
            toast(t('map_vacation'));
            return;
        }
        if (name === view.screen) return;

        const { chosen, number } = continent;
        if (name === 'continent') {
            if (view.screen !== 'region') openContinent(number);
            else openContinent(region.galaxy, region.system).then(() => goToRegion(region.system));
            return;
        }
        if (name === 'region' && view.screen === 'continent' && chosen) {
            actions.region(`${number}:${chosen.region}`);
            return;
        }
        view.screen = name;
        closeDossier();
        remember();
        draw();
    },

    'toggle-list'() {
        view.list = !view.list;
        localStorage.setItem(LIST_KEY, view.list ? '1' : '');
        draw();
    },

    /** After the last region of a continent comes the first one of the next. */
    'step-region'(step) {
        const system = region.system + Number(step);
        const jump = system < 1 ? -1 : system > world.regions ? 1 : 0;
        loadRegion(region.galaxy + jump, system);
    },

    'step-continent': (step) => openContinent(((continent.number - 1 + Number(step) + world.continents.length) % world.continents.length) + 1),

    /** From the world to a continent, or from anywhere to a region or a base on its chart. */
    async locate(value) {
        const [number, system, location] = positionOf(value);
        const isElsewhere = view.screen !== 'continent' || continent.number !== number;
        if (!system && !WIDE.matches) view.list = false;
        if (isElsewhere) await openContinent(number, system);
        if (system) await choose(system, location ?? null);
    },

    'own-base'() {
        const { bases } = continentOf(continent.number);
        const { region: number, location } = bases.find(({ region: own, location: at }) => `${continent.number}:${own}:${at}` === store.state.base.coordinates) ?? bases[0];
        choose(number, location);
    },

    zoom: (factor) => zoom(Number(factor)),

    filter(relation) {
        if (!continent.hidden.delete(relation)) continent.hidden.add(relation);
        localStorage.setItem(FILTER_KEY, [...continent.hidden].join(' '));
        continent.lines = LINES;
        drawMarks();
        draw();
    },

    'more-lines'() {
        continent.lines += LINES * 2;
        draw();
    },

    plot: (position) => openDossier('plot', Number(position)),

    installation() {
        const pan = view.screen === 'region' && $('.pan:has(.land)');
        const { area } = region.map.installation;
        if (pan) centerScene(pan, (area.left + area.width / 2) / 100);
        openDossier('installation');
    },

    'donate-from'(id) {
        dossier.input = { base: Number(id) };
        drawDossier();
    },

    offer(index) {
        dossier.input[RESOURCES[index]] = offerLimit(Number(index));
        drawDossier();
    },

    donate(installation) {
        const [metal, crystal, deuterium] = offers();
        send(urls.donate, { installation, base: donor().id, metal, crystal, deuterium }, ({ given }) => {
            dossier.input = { base: dossier.input.base };
            toast(t('donated', { amount: number(given.reduce((sum, amount) => sum + amount, 0)) }));
            reload();
            if (view.screen === 'continent') loadBases().catch(() => {});
        });
    },

    async region(value) {
        const [galaxy, system, position] = positionOf(value);
        if (!region) {
            toast(t('map_vacation'));
            return;
        }
        view.screen = 'region';
        closeDossier();
        await loadRegion(galaxy, system);
        draw();
        if (position) openDossier('plot', position);
    },

    continent(count) {
        dossier.input.continent = Number(count);
        drawDossier();
    },

    'chosen-region'(galaxy) {
        const input = $('#sc-sheet input[data-input=region]');
        const place = `${dossier.input.continent ?? galaxy}:${Math.min(world.regions, Math.max(1, Number(input.value) || 1))}`;
        if (view.screen === 'continent') actions.locate(place);
        else actions.region(place);
    },

    spy(value) {
        const [position, type] = positionOf(value);
        send(urls.sendQuickFleet, { ...target(position, type), mission: RECON, shipCount: 1 }, () => toast(t('drones_sent')));
    },

    salvage(position) {
        const { debris } = locationAt(Number(position));
        send(urls.sendQuickFleet, { ...target(Number(position), DEBRIS), mission: SALVAGE, shipCount: debris.requiredShips }, () => {
            closeDossier();
            toast(t('fleet_sent'));
        });
    },

    fire(position) {
        const { count = 1, priority = 0 } = dossier.input;
        send(urls.fireMissiles, { ...target(Number(position)), missile_count: count, target_priority: priority }, () => {
            closeDossier();
            toast(t('missiles_fired'));
            reload();
        });
    },

    aim(priority) {
        dossier.input.priority = Number(priority);
        drawDossier();
    },

    radar: (position) => send(urls.radar, target(Number(position)), ({ fleets }) => {
        openDossier('radar', { position: Number(position), fleets });
    }),

    relocate: (position) => send(urls.relocate, target(Number(position)), () => {
        openDossier('details');
        toast(t('relocation_started'));
        reload();
    }),

    comrade: (id) => send(urls.inviteComrade, { receiver_id: id }, () => toast(t('request_sent'))),
};

/* ---------- dossiers ---------- */

/** Rows of a dossier that lead to an order: a page to prepare it, or an action right away. */
const choice = (url, name, content) => link(url, `${icon(name)}<span><b>${content}</b></span>`, { style: 'order' });
const order = (action, value, name, content, note, disabled = false) => button(action, `${icon(name)}<span><b>${content}</b>${note ? `<small>${note}</small>` : ''}</span>`, { value, style: 'order', disabled });

/** Missions the server allows at a body of a location, as links to the fleet screen. */
function missionLinks(position, body, types) {
    const icons = { [TRANSPORT]: 'package', [DEPLOYMENT]: 'anchor', [JOINT_DEFENSE]: 'shield', [ATTACK]: 'swords', [OUTPOST_STRIKE]: 'alert-triangle' };
    const allowed = body.availableMissions.map(({ missionType }) => (missionType === 10 ? OUTPOST_STRIKE : missionType));

    return types.filter((type) => allowed.includes(type))
        .map((type) => choice(missionUrl(position, body.planetType, type), icons[type], t(`missions.${type}`))).join('');
}

function activityOf({ activity }) {
    if (!activity) return '';
    if (activity.idleTime) return t('active_ago', { minutes: activity.idleTime });

    return activity.showActivity ? t('active_now') : '';
}

function debrisOf(place) {
    const { debris, position } = place;
    if (!debris) return '';

    const available = position === world.expedition ? region.availablePathfinders : region.availableRecyclers;
    const amounts = Object.values(debris.resources).map(({ amount }, index) => (amount ? line(t(RESOURCES[index]), number(amount), { image: picture(RESOURCES[index]) }) : '')).join('');

    return `<h2>${t('debris')}</h2>${amounts}<div class="orders">
        ${order('salvage', position, 'package', t('missions.8'), t('ships_needed', { count: number(debris.requiredShips), available: number(available) }), !available || !region.canFly)}</div>`;
}

const stageOf = (position) => region.map.locations.find((item) => item.position === position)?.stageName ?? '';

function foreign(place) {
    const { position, base, outpost, player, actions: can, relation } = place;
    const { actions: links } = player;
    const missiles = region.availableMissiles;
    const status = statusOf(player);
    // What happens at the base of someone who is away is the work of others.
    const activity = player.absence ? '' : activityOf(base);
    const spying = (type) => order('spy', `${position}:${type}`, 'eye', t('missions.6'), t('drones_here', { count: number(region.availableProbes) }), !can.canEspionage || !region.canFly);

    // Nothing reaches the bases of those on vacation, not even a transport.
    const trips = (body, types) => (player.isOnVacation ? '' : missionLinks(position, body, player.isNewbie ? types.filter((type) => ![ATTACK, OUTPOST_STRIKE].includes(type)) : types));
    const orders = [
        can.canMissileAttack ? order('dossier', `fire:${position}`, 'send', t('fire_missiles'), t('missiles_here', { count: number(missiles) }), !missiles) : '',
        can.canPhalanx ? order('radar', position, 'world', t('radar'), can.phalanxInactiveReason, !can.phalanxActive) : '',
        trips(base, [JOINT_DEFENSE, TRANSPORT]),
    ].join('');

    const body = `${heading(escape(base.planetName), t('location', { coordinates: coordinates(position) }))}
        ${player.look ? card(player.look, player.playerName) : line(t('commander'), escape(player.playerName))}
        ${player.allianceTag ? line(t('alliance'), `[${escape(player.allianceTag)}] ${escape(player.allianceName)}`) : ''}
        ${links.highscore.available ? line(t('ranking'), link(links.highscore.link, `#${number(links.highscore.rank)}`, { style: 'txt' })) : ''}
        ${line(t('relation'), t(`relations.${relation}`))}${line(t('stage'), stageOf(position))}
        ${status.length ? line(t('state'), status.join(', '), { style: 'long' }) : ''}${activity ? line(t('activity'), activity) : ''}
        ${player.protection ? `<p class="t no">${player.protection}</p>` : ''}
        ${player.isSimulated ? line(t('run_by'), t('the_game')) : ''}
        ${orders ? `<h2>${t('orders')}</h2><div class="orders">${orders}</div>` : ''}
        ${debrisOf(place)}
        ${outpost ? `<h2>${t('outpost')}: ${escape(outpost.planetName)}</h2><div class="orders">${spying(OUTPOST)}${trips(outpost, [ATTACK, OUTPOST_STRIKE, JOINT_DEFENSE, TRANSPORT])}</div>` : ''}
        ${links.message.available ? `<h2>${t('contact')}</h2><div class="orders">
            ${choice(`${urls.chat}?playerId=${player.playerId}`, 'message', t('write'))}
            ${relation === 'ally' ? '' : order('comrade', player.playerId, 'users', t('ask_comrade'), '')}</div>` : ''}`;

    const canAttack = base.availableMissions.some(({ missionType }) => missionType === ATTACK);
    const spy = button('spy', `${icon('eye')}${t('missions.6')}`, { value: `${position}:${BASE}`, style: 'plate', disabled: !can.canEspionage || !region.canFly });
    const attack = link(missionUrl(position, BASE, ATTACK), `${icon('swords')}${t('missions.1')}`, { style: 'go red' });

    return { body, foot: canAttack && !player.isOnVacation && !player.isNewbie ? `<div class="two">${spy}${attack}</div>` : '' };
}

function own(place) {
    const { position, base, outpost } = place;
    const current = store.state.bases.find(({ id }) => id === base.planetId);
    const enter = (body, label, style) => (body.planetId === region.currentPlanetId
        ? link(urls.industry, label, { style }) : link(`${urls.industry}?cp=${body.planetId}`, label, { style }));
    const trips = (body) => (body.planetId === region.currentPlanetId ? `<p class="t">${t('you_are_here')}</p>` : `<div class="orders">${missionLinks(position, body, [TRANSPORT, DEPLOYMENT])}</div>`);

    return {
        body: `${current ? photo(current.image, stageOf(position)) : ''}${heading(escape(base.planetName), t('location', { coordinates: coordinates(position) }))}
            ${trips(base)}${debrisOf(place)}${installationLine()}
            ${outpost ? `<h2>${t('outpost')}: ${escape(outpost.planetName)}</h2>${trips(outpost)}${enter(outpost, t('enter_outpost'), 'plate')}` : ''}`,
        foot: enter(base, t('enter_base'), 'go'),
    };
}

function free(place) {
    const { position, row: { availableMissions }, reserved, destroyed } = place;
    const settle = availableMissions.find(({ missionType }) => missionType === SETTLE);
    const move = availableMissions.find(({ missionType }) => missionType === 0);
    const { climateName, effects } = continentOf(region.galaxy);
    const open = !reserved && !destroyed && settle;

    return {
        body: `${heading(nameOf(place), t('location', { coordinates: coordinates(position) }))}
            ${line(t('climate'), climateName)}${effects ? `<p class="t">${effects}</p>` : ''}
            <p class="t">${t(reserved ? 'reserved_use' : destroyed ? 'ruins_use' : 'free_use')}</p>${installationLine()}${debrisOf(place)}
            ${open && move?.planetMovePossible && !store.state.base.outpost ? `<h2>${t('or_move')}</h2><div class="orders">${order('dossier', `relocate:${position}`, 'anchor', t('move_base', { name: escape(store.state.base.name) }), t('influence_price', { amount: number(world.relocationCost) }))}</div>` : ''}`,
        foot: open ? `${settle.obstacles.length ? `<p>${settle.obstacles.join('<br>')}</p>` : ''}
            ${settle.obstacles.length ? button('plot', t('missions.7'), { value: position, style: 'go', disabled: true }) : link(missionUrl(position, BASE, SETTLE), `${icon('flag')}${t('missions.7')}`, { style: 'go' })}` : '',
    };
}

/** A platform taken by the pirates, or the place where it was. Its garrison has to be spied on. */
function platformSheet(place) {
    const { platform } = region;
    const { position } = place;
    const at = t('location', { coordinates: coordinates(position) });
    if (!platform) {
        return { body: `${heading(t(place.debris ? 'platform_wreck' : 'open_sea'), at)}<p class="t">${t(place.debris ? 'platform_wreck_use' : 'platform_none')}</p>${debrisOf(place)}`, foot: '' };
    }

    const { level, expiresAt, fuel, influence, maxPoints, tooStrong } = platform;
    const distance = nearestOwn(region.system, region.galaxy);
    const spy = button('spy', `${icon('eye')}${t('missions.6')}`, { value: `${position}:${PLATFORM}`, style: 'plate', disabled: !region.availableProbes || !region.canFly });
    const attack = tooStrong ? button('plot', `${icon('swords')}${t('missions.1')}`, { value: position, style: 'go red', disabled: true })
        : link(missionUrl(position, PLATFORM, ATTACK), `${icon('swords')}${t('missions.1')}`, { style: 'go red' });

    return {
        body: `${photo(picture('headers/platform'), t('pirates'))}${heading(`${platformName(level)} ${pips(level)}`, at)}
            <p class="t">${t('platform_use')}</p>
            ${line(t('leaves_platform'), timeLeft(expiresAt), { image: picture('time') })}
            ${distance ? line(t('distance'), awayText(distance.distance)) : ''}
            ${maxPoints ? line(t('platform_for'), t('up_to_points', { points: number(maxPoints) }), { style: tooStrong ? 'no' : '' }) : ''}
            <h2>${t('platform_loot')}</h2>${line(t('fuel'), number(fuel), { image: picture('fuel') })}${influence ? line(t('influence'), number(influence), { image: picture('influence') }) : ''}
            <p class="t">${influence ? `${t('platform_influence_use')} ` : ''}${t('platform_loot_use')}</p>
            <h2>${t('garrison')}</h2><p class="t">${t('garrison_use')}</p>${line(t('drones_ready'), number(region.availableProbes))}
            ${debrisOf(place)}`,
        foot: `${tooStrong ? `<p>${t('platform_too_easy')}</p>` : ''}<div class="two">${spy}${attack}</div>`,
    };
}

/* The installation of the region: what it gives, what it needs, and who has helped. */

/** Bases of the player that can give resources to the installation. */
const donorBases = () => store.state.bases.filter(({ outpost, coordinates: place }) => !outpost && place.startsWith(`${region.galaxy}:${region.system}:`));

/** The base that gives. Unless the player chooses another one, it is the current one. */
function donor() {
    const bases = donorBases();
    return bases.find(({ id }) => id === dossier.input.base) ?? bases.find(({ current }) => current) ?? bases[0] ?? null;
}

const donorStock = (index) => Math.max(0, Math.floor(donor().current ? stock(index) : donor().stock[index]));

/** The most of a resource that can be given: what is still needed, as far as the base has it. */
const offerLimit = (index) => Math.min(region.installation.cost[index] - region.installation.given[index], donorStock(index));

const offers = () => RESOURCES.map((name, index) => Math.min(dossier.input[name] ?? 0, offerLimit(index)));

function needs({ cost, given, level }) {
    const canGive = Boolean(donor()) && !store.state.player.vacation;

    return `<h2>${t('needed_for', { level: level + 1 })}</h2><div class="load">${RESOURCES.map((name, index) => {
        const limit = canGive ? offerLimit(index) : 0;
        const isFull = given[index] >= cost[index];

        return `<div class="want"><div class="ln"><img src="${picture(name)}" alt=""><span>${t(name)}<small class="${isFull ? 'up' : ''}">${number(given[index])} / ${number(cost[index])}</small></span>
            ${isFull ? `<b class="up">${icon('check')}</b>` : canGive ? `<input type="number" inputmode="numeric" min="0" max="${limit}" placeholder="0" value="${offers()[index] || ''}" data-input="${name}" aria-label="${t(name)}" ${limit ? '' : 'disabled'}>
            ${button('offer', t('fill'), { value: index, style: 'plate', disabled: !limit || offers()[index] === limit })}` : ''}</div>
            <div class="meter" style="--p:${Math.min(100, (given[index] / Math.max(1, cost[index])) * 100)}%"></div></div>`;
    }).join('')}</div>`;
}

function works({ level, worksStart, worksEnd }) {
    return `${line(t('works_ready', { level: level + 1 }), timeLeft(worksEnd), { image: picture('time') })}
        <div class="meter" style="--p:${progress(worksStart, worksEnd)}%" data-start="${worksStart}" data-until="${worksEnd}"></div>`;
}

/** Every level with what it gives. Some only lead to the next one that changes something. */
const steps = ({ level, levels: list }) => `<h2>${t('levels')}</h2><ol class="grades">${list.map(({ effect, isStep, cost, time }, index) => {
    const goal = list.findIndex((item, other) => other > index && !item.isStep) + 1;

    return `<li class="${index < level ? 'done' : index === level ? 'next' : ''}"><i>${index < level ? icon('check') : index + 1}</i>
        <span><b class="${isStep ? 'none' : ''}">${isStep ? (goal ? t('leads_to', { level: goal }) : t('no_change')) : effect}</b><small>${number(cost)} · ${duration(time)}</small></span></li>`;
}).join('')}</ol>`;

const donors = ({ donors: list }) => `<h2>${t('donors')}</h2>${list.length ? `<ol class="donors">${list.map(({ name, alliance, amounts }) =>
    `<li class="${name === store.state.player.name ? 'me' : ''}"><span><b>${escape(name)}</b>${alliance ? ` [${escape(alliance)}]` : ''}</span>${resourceRow(amounts)}</li>`).join('')}</ol>` : `<p class="t">${t('no_donors')}</p>`}`;

function installationSheet() {
    const { installation, map: { installation: { photo: image } } } = region;
    const { id, name, level, levels: list, effect, description, cost, worksEnd } = installation;
    const bases = donorBases();
    const isWorking = worksEnd > now();
    const total = cost && donor() ? offers().reduce((sum, amount) => sum + amount, 0) : 0;
    const choice = cost && bases.length > 1 ? `<h2>${t('donate_from')}</h2><div class="options">${bases.map((base) => button('donate-from', escape(base.name), {
        value: base.id, style: 'option', 'aria-pressed': base.id === donor().id ? 'true' : 'false',
    })).join('')}</div>` : '';

    const foot = isWorking ? `<p class="ok">${t('works_closed')}</p>`
        : !cost ? `<p class="ok">${level === list.length ? t('fully_repaired') : t('works_done')}</p>`
            : !bases.length ? `<p>${t('donate_no_base')}</p>`
                : button('donate', total ? t('donate_amount', { amount: number(total) }) : t('donate'), { value: id, style: 'go', disabled: !total || store.state.player.vacation });

    return {
        body: `${image ? photo(image, t('region_at', { coordinates: `${region.galaxy}:${region.system}` })) : ''}
            ${heading(`${name} ${pips(level)}`, `${t('region_at', { coordinates: `${region.galaxy}:${region.system}` })} · ${level ? t('level', { level }) : t('in_ruins')}`)}
            <p class="t">${description}</p>
            ${line(t('effect_now'), effect ?? t('none'), { style: effect ? 'up' : '' })}
            ${isWorking ? works(installation) : ''}${cost ? `${needs(installation)}${choice}<p class="t">${t('donate_rules')}</p>` : ''}
            ${steps(installation)}${donors(installation)}`,
        foot,
    };
}

/** What the installation of the region does, for those who live there or think about it. */
const installationLine = () => (region.installation ? `<div class="orders">${button('installation', `${icon(INSTALLATION_ICONS[region.installation.type])}<span><b>${region.installation.name}</b><small>${stateOf(region.installation)}</small></span>`, { style: 'order' })}</div>` : '');

/** Region picker: the number of the region and the way there. */
const picker = (continent) => ({
    body: `<h2>${t('region')}</h2>${stepper('region', dossier.input.region ?? region?.system ?? 1, world.regions)}`,
    foot: button('chosen-region', `${icon('map-pin')}${t('show_region')}`, { value: continent, style: 'go' }),
});

const ownBases = (count) => continentOf(count).bases.map(({ name, region: system, location }) =>
    order(view.screen === 'continent' ? 'locate' : 'region', `${count}:${system}:${location}`, 'flag', escape(name), `${count}:${system}:${location}`)).join('');

/** On the chart, a base also leads to the landscape of its region. */
const withRegion = (sheet) => (view.screen === 'continent' ? {
    ...sheet, body: `${sheet.body}<div class="orders">${order('region', `${region.galaxy}:${region.system}`, 'photo', t('show_region'), `${region.galaxy}:${region.system}`)}</div>`,
} : sheet);

register({
    plot(position) {
        if (!region) return null;

        const place = locationAt(position);
        if (position === world.expedition) {
            return {
                body: `${photo(picture('headers/fleet1'), t('open_sea'))}${heading(t('open_sea'), t('location', { coordinates: coordinates(position) }))}
                    <p class="t">${t('open_sea_use')}</p>${debrisOf(place)}`,
                foot: link(missionUrl(position, BASE, EXPEDITION), `${icon('send')}${t('missions.15')}`, { style: 'go' }),
            };
        }
        if (position === world.platform) return withRegion(platformSheet(place));
        if (!place.base) return withRegion(free(place));

        return withRegion(place.relation === 'own' ? own(place) : foreign(place));
    },

    installation: () => (region?.installation ? withRegion(installationSheet()) : null),

    /** A region of the chart: how far it is and who lives there. */
    shore(count) {
        const { climateName } = continentOf(continent.number);
        const { square, island } = aboutRegion(count);
        const place = `${continent.number}:${count}`;
        const near = nearestOwn(count);
        const bases = basesIn(count);
        const site = siteIn(count);
        const installation = installationIn(count);

        return {
            body: `${heading(t('region_at', { coordinates: place }), [climateName, t(island ? 'on_island' : 'on_coast'), t('square', { square })].join(', '))}
                ${near ? line(t('distance'), `${awayText(near.distance)}${near.distance ? ` <small>${t('from_base', { name: escape(near.name) })}</small>` : ''}`) : ''}
                ${line(t('occupied'), t('occupied_of', { count: bases.length, total: world.locations }))}
                ${installation ? `<h2>${t('inland')}</h2><div class="orders">${order('locate', `${place}:${INLAND}`, INSTALLATION_ICONS[installation.type], installation.name, stateOf(installation))}</div>` : ''}
                ${site ? `<h2>${t('off_the_coast')}</h2><div class="orders">${order('locate', `${place}:${site.location}`, RELATION_ICONS[site.relation], site.name, holderOf(site))}</div>` : ''}
                ${bases.length ? `<h2>${t('who_is_here')}</h2><div class="orders">${bases.map((base) =>
        order('locate', `${place}:${base.location}`, RELATION_ICONS[base.relation], `${escape(base.name)}${absenceMark(standing(base))}`, `${place}:${base.location} · ${ownerOf(base)}`)).join('')}</div>` : `<p class="t">${t('empty_coast')}</p>`}`,
            foot: button('region', `${icon('photo')}${t('show_region')}`, { value: place, style: 'go' }),
        };
    },

    continent(value) {
        const count = Number(value);
        const { climateName, effects, temperature, image, bases } = continentOf(count);
        const { body, foot } = picker(count);
        lookAtClimate(count);

        return {
            body: `${photo(image, climateName)}${heading(t('continent', { number: count }), climateName)}
                ${line(t('temperature'), `${temperature[0]} °C – ${temperature[1]} °C`)}${effects ? `<p class="t">${effects}</p>` : ''}
                ${bases.length ? `<h2>${t('your_bases')}</h2><div class="orders">${ownBases(count)}</div>` : ''}${body}`,
            foot,
        };
    },

    goto() {
        const chosen = dossier.input.continent ?? region.galaxy;
        const { body, foot } = picker(chosen);
        const continents = world.continents.map(({ number: count, climateName }) => button('continent', `<b>${count}</b><small>${climateName}</small>`, {
            value: count, style: 'option', 'aria-pressed': count === chosen ? 'true' : 'false',
        })).join('');
        const bases = world.continents.map(({ number: count }) => ownBases(count)).join('');

        return { body: `${heading(t('go_to_region'))}<h2>${t('continents')}</h2><div class="options four">${continents}</div>${body}<h2>${t('your_bases')}</h2><div class="orders">${bases}</div>`, foot };
    },

    fire(value) {
        const place = locationAt(Number(value));
        if (!place.base) return null;

        const { priority = 0 } = dossier.input;
        const max = region.availableMissiles;
        const count = Math.min(dossier.input.count ?? 1, max);
        const options = world.missileTargets.map((name, key) => button('aim', name, {
            value: key, style: 'option', 'aria-pressed': key === priority ? 'true' : 'false',
        })).join('');

        return {
            body: `${heading(t('fire_missiles'), t('at_base', { base: nameOf(place) }))}
                ${line(t('flight_time'), duration(place.actions.missileFlightTime), { image: picture('time') })}
                ${line(t('in_silo'), number(max))}
                <h2>${t('how_many_missiles')}</h2>${stepper('count', count, max)}
                <h2>${t('aim_first')}</h2><div class="options">${options}</div>`,
            foot: `${button('fire', t('fire_count', { count: number(count) }), { value: place.position, style: 'go red', disabled: !count })}
                ${button('plot', t('back'), { value: place.position, style: 'plate' })}`,
        };
    },

    radar({ position, fleets }) {
        const list = fleets.map(({ mission, returning, from, to, end, ships, shipCount }) => `<h2>${returning ? t('returning', { mission }) : mission}</h2>
            ${line(`${placeName(from)} → ${placeName(to)}`, timeLeft(end))}
            ${ships.length ? ships.map(({ name, amount }) => line(name, number(amount))).join('') : line(t('ship_count'), number(shipCount))}`).join('');

        return {
            body: `${heading(t('radar'), t('at_base', { base: nameOf(locationAt(position)) }))}${list || `<p class="t">${t('radar_nothing')}</p>`}`,
            foot: button('plot', t('back'), { value: position, style: 'plate' }),
        };
    },

    relocate(value) {
        const { base, player } = store.state;
        const missing = player.influence < world.relocationCost;

        return {
            body: `${heading(t('move_base', { name: escape(base.name) }), t('from_to', { from: base.coordinates, to: coordinates(value) }))}
                <p class="t">${t('move_use')}</p>${line(t('influence'), number(world.relocationCost), { image: picture('influence'), style: missing ? 'no' : '' })}`,
            foot: `${missing ? `<p>${t('not_enough_influence')}</p>` : ''}${button('relocate', t('move_confirm'), { value, style: 'go', disabled: missing })}
                ${button('plot', t('back'), { value, style: 'plate' })}`,
        };
    },
});

/* ---------- start ---------- */

/** New state arrived from the server. The region belongs to the base that looks at it. */
export function update() {
    if (store.state.base.id !== baseId || now() - regionReceived > REGION_LASTS) {
        baseId = store.state.base.id;
        reload();
    }
    if (view.screen === 'continent' && now() - continent.received > REGION_LASTS) loadBases().catch(() => {});
}

export function start() {
    WIDE.addEventListener('change', draw);
    const address = new URLSearchParams(location.search);
    const position = Number(address.get('position'));
    const wanted = Number(address.get('continent'));
    if (address.has('world')) {
        view.screen = 'world';
        draw();
    }
    if (wanted >= 1 && wanted <= world.continents.length) openContinent(wanted);
    if (region && position >= 1 && position <= world.platform) openDossier('plot', position);
}
