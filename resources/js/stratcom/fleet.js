/** The fleet screen: preparing a trip in one go, and the fleets that are at sea. */

import { ask } from './api.js';
import { closeDossier, dossier, openDossier, register } from './dossiers.js';
import { clock, duration, escape, number, short } from './format.js';
import { describe, evacuationUrl, fleetName, MISSION_IMAGES, placeName, RELATION_ICONS } from './frame.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, operations, RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, heading, icon, line, link, objectImage, picture, progress, timeLeft, toast } from './ui.js';

const TRANSPORT = 3;
const DEPLOYMENT = 4;
const JOINT_ATTACK = 2;
const JOINT_DEFENSE = 5;
const RECON = 6;
const SETTLE = 7;
const SALVAGE = 8;
const EXPEDITION = 15;
const AGGRESSIVE = [1, JOINT_ATTACK, 9];

const BASE = 1;
const DEBRIS = 2;
const OUTPOST = 3;
const PLATFORM = 5;

const SHIPS = { probe: 210, settler: 208, salvager: 209, pathfinder: 219 };
const HOURS_OF_DEFENSE = [0, 1, 2, 4, 8, 16, 32];

/** What the player is preparing. */
const plan = {
    ships: {},
    target: { continent: '', region: '', location: '', type: BASE },
    mission: null,
    cargo: [0, 0, 0],
    speed: 100,
    hours: 1,
    joint: 0,
    escort: false,
};

/** Either 'port' or 'sea'. */
let screen = $('#sc-base')?.dataset.screen;

/** What the server says about the destination with these ships, and whether it is still up to date. */
let answer = null;
let outdated = false;
let problemWithTarget = null;

/* ---------- the plan ---------- */

const port = () => store.state.port;
const inPort = (id) => port().ships.find((ship) => ship.id === Number(id));
const chosen = () => port().ships.filter(({ id }) => plan.ships[id] > 0);
const shipCount = () => chosen().reduce((sum, { id }) => sum + plan.ships[id], 0);
const cargoRoom = () => chosen().reduce((sum, { id, cargo }) => sum + plan.ships[id] * cargo, 0);
const loaded = () => plan.cargo.reduce((sum, amount) => sum + amount, 0);

const coordinates = ({ continent, region, location }) => `${continent}:${region}:${location}`;
const hasTarget = () => Boolean(plan.target.continent && plan.target.region && plan.target.location);
const isExpedition = () => plan.target.location === port().expeditions.location;
const isAtPlatform = () => plan.target.location === port().world.platform;
const isHere = () => coordinates(plan.target) === store.state.base.coordinates
    && plan.target.type === (store.state.base.outpost ? OUTPOST : BASE);

const place = (text, type = BASE) => {
    const [continent, region, location] = text.split(':').map(Number);

    return { continent, region, location, type };
};

const trip = () => {
    const speeds = answer?.trip?.speeds;

    return speeds?.find(({ speed }) => speed === plan.speed) ?? speeds?.at(-1) ?? null;
};

const comesBack = () => ![DEPLOYMENT, SETTLE].includes(plan.mission);
const staysFor = () => (plan.mission === JOINT_DEFENSE || plan.mission === EXPEDITION ? plan.hours * 3600 : 0);

/** Mission that is obvious from the destination. An attack always has to be chosen by the player. */
function obviousMission() {
    const possible = answer.missions.filter((mission) => mission.possible).map(({ type }) => type);

    if (plan.joint) return possible.includes(JOINT_ATTACK) ? JOINT_ATTACK : null;
    if (isExpedition() && plan.target.type !== DEBRIS) return EXPEDITION;
    if (plan.target.type === DEBRIS) return SALVAGE;
    if (answer.relation === 'own') return TRANSPORT;

    return possible.length === 1 ? possible[0] : null;
}

/** The first thing that keeps the fleet in port, or null. */
function obstacle() {
    const { player, attackBlock, fleetSlots, resources } = store.state;
    if (player.vacation) return t('blocked.vacation');
    if (!shipCount()) return t('choose_ships');
    if (!hasTarget()) return t('choose_target');
    if (isHere()) return t('already_there');
    if (problemWithTarget) return problemWithTarget;
    if (!answer || outdated) return null;

    const mission = answer.missions.find(({ type }) => type === plan.mission);
    if (!mission) return t('choose_mission');
    if (!mission.possible) return reasonAgainst(mission);
    if (attackBlock && [...AGGRESSIVE, RECON].includes(plan.mission)) return t('attack_block');
    if (fleetSlots.used >= fleetSlots.max) return t('no_slots');

    const { expeditions } = port();
    if (plan.mission === EXPEDITION && expeditions.used >= expeditions.max) return t('no_expeditions');

    const { fuel } = trip() ?? {};
    if (fuel === undefined) return t('choose_ships');
    if (fuel > answer.trip.fuelCapacity) return t('tanks_too_small');
    if (fuel + plan.cargo[2] > stock(2)) {
        return t('missing_fuel', { amount: number(Math.ceil(fuel + plan.cargo[2] - stock(2))) });
    }
    if (loaded() > answer.trip.cargo) return t('too_much_cargo');

    return null;
}

const reasonAgainst = ({ type, reason }) => (reason ? escape(reason) : t(`why_not.${type}`));

/** Puts the plan back within what is in this port. */
function trim() {
    port().ships.forEach(({ id, amount }) => {
        plan.ships[id] = Math.min(plan.ships[id] ?? 0, amount);
    });
    trimCargo();
}

function trimCargo() {
    let room = cargoRoom();
    plan.cargo = plan.cargo.map((amount, index) => {
        const possible = Math.max(0, Math.floor(Math.min(amount, room, stock(index))));
        room -= possible;

        return possible;
    });
}

/** The most that can be loaded of a resource. The trip needs its share of the fuel. */
function mostOf(index) {
    const available = stock(index) - (index === 2 ? trip()?.fuel ?? 0 : 0);

    return Math.max(0, Math.floor(Math.min(available, cargoRoom() - loaded() + plan.cargo[index])));
}

/** The most valuable first, as not everything may fit. */
function loadAll() {
    plan.cargo = [0, 0, 0];
    [2, 1, 0].forEach((resource) => { plan.cargo[resource] = mostOf(resource); });
}

/* ---------- questions for the server ---------- */

let waiting;
let question = 0;

/** Whether everything that fits has to be loaded as soon as the trip is known. */
let evacuating = false;

/** Asks about the trip once the player has stopped changing it for a moment. */
function check({ keepMission = true } = {}) {
    outdated = true;
    clearTimeout(waiting);
    if (!hasTarget() || isHere()) {
        answer = null;
        outdated = false;
        problemWithTarget = null;
        return;
    }
    waiting = setTimeout(() => askAboutTrip(keepMission), 220);
}

async function askAboutTrip(keepMission) {
    const current = ++question;
    let result = null;
    let problem = null;
    try {
        result = await ask(urls.checkTarget, { ...targetData(), ...shipData(), mission: plan.mission ?? TRANSPORT, holdingtime: plan.hours });
    } catch (error) {
        problem = error.message;
    }
    // Only the answer to the last question counts.
    if (current !== question) return;

    answer = result;
    problemWithTarget = problem;
    outdated = false;
    if (answer && evacuating) {
        // Only now it is known how much fuel is left to take along.
        evacuating = false;
        loadAll();
    }
    if (answer && (!keepMission || !plan.mission)) {
        const before = plan.mission;
        plan.mission = obviousMission();
        if (plan.mission !== before) check();
    }
    draw();
}

const targetData = () => {
    const { continent, region, location, type } = plan.target;

    return { galaxy: continent, system: region, position: location, type, union: plan.joint };
};

const shipData = () => Object.fromEntries(chosen().map(({ id }) => [`am${id}`, plan.ships[id]]));

/* ---------- ships in port ---------- */

const tile = ({ object, id, name, amount }) => {
    const count = plan.ships[id] ?? 0;

    return `<div class="tile ship ${amount ? '' : 'none lock'} ${count ? 'on' : ''}" data-key="ship-${id}">
        ${button('ship', `<img src="${objectImage(object)}" alt="" loading="lazy"><b class="q">${short(amount)}</b><span>${name}</span>`, {
        value: id, disabled: !amount, 'aria-pressed': count ? 'true' : 'false', 'aria-label': `${name}, ${t('in_port', { count: number(amount) })}`,
    })}
        <div class="nx"><input type="number" inputmode="numeric" min="0" max="${amount}" placeholder="0" value="${count || ''}" data-plan="ship:${id}" ${amount ? '' : 'disabled'} aria-label="${t('how_many', { name })}"></div></div>`;
};

function ships() {
    const { formations } = port();
    const pick = (value, label) => button('pick', label, { value, style: 'plate' });
    const saved = formations.map(({ id, name }) => button('formation', escape(name), { value: id, style: 'plate chip' })).join('');

    return `<div class="tools">${pick('warships', t('warships'))}${pick('cargo', t('cargo_ships'))}${pick('all', t('all'))}${pick('none', t('none'))}
            ${saved}${button('dossier', `${icon('list')}${t('formations')}`, { value: 'formations', style: 'plate' })}</div>
        ${['warships', 'support'].map((group) => `<h2>${t(group)}</h2>
            <div class="grid">${port().ships.filter((ship) => ship.group === group).map(tile).join('')}</div>`).join('')}`;
}

/* ---------- order ---------- */

function destination() {
    const { target } = plan;
    const { world, jointAttacks, expeditions } = port();
    const field = (name, max) => `<input type="number" inputmode="numeric" min="1" max="${max}" value="${target[name]}" data-plan="target:${name}" aria-label="${t(name)}">`;
    const isTarget = (text, type) => coordinates(target) === text && target.type === type;

    const bases = store.state.bases.filter((base) => !base.current).map((base) => button('to', `<img src="${base.image}" alt=""><span><b>${escape(base.name)}</b><small>${base.coordinates}</small></span>`, {
        value: `${base.coordinates}:${base.outpost ? OUTPOST : BASE}`,
        style: 'place',
        'aria-pressed': isTarget(base.coordinates, base.outpost ? OUTPOST : BASE) && !plan.joint ? 'true' : 'false',
    }));
    const attacks = jointAttacks.map((attack) => button('joint', `<img src="${objectImage(MISSION_IMAGES[JOINT_ATTACK])}" alt=""><span><b>${escape(attack.name)}</b><small>${t('joint_with', { name: escape(attack.creator) })}</small></span>`, {
        value: attack.id, style: 'place', 'aria-pressed': plan.joint === attack.id ? 'true' : 'false',
    }));
    const { continent, region } = place(store.state.base.coordinates);
    const sea = expeditions.max ? [button('to', `<img src="${objectImage(MISSION_IMAGES[EXPEDITION])}" alt=""><span><b>${t('expedition')}</b><small>${expeditions.used} / ${expeditions.max}</small></span>`, {
        value: `${continent}:${region}:${expeditions.location}:${BASE}`, style: 'place', 'aria-pressed': isExpedition() ? 'true' : 'false',
    })] : [];

    const bodies = isAtPlatform() ? [[PLATFORM, 'platform'], [DEBRIS, 'debris']] : [[BASE, 'base'], [OUTPOST, 'outpost'], [DEBRIS, 'debris']];
    const types = bodies.map(([type, name]) => button('type', t(name), {
        value: type, style: 'plate', 'aria-pressed': target.type === type ? 'true' : 'false',
    })).join('');

    return `<h2>${t('destination')}</h2>
        <div class="places">${[...attacks, ...bases, ...sea].join('')}</div>
        <div class="coords">${field('continent', world.continents)}<i>:</i>${field('region', world.regions)}<i>:</i>${field('location', world.platform)}
            ${link(urls.map, `${icon('map-pin')}${t('map')}`, { style: 'plate' })}</div>
        <div class="seg">${types}</div>${whoIsThere()}`;
}

function whoIsThere() {
    if (!hasTarget() || !answer) return '';

    const { targetPlanet, targetPlayerName, targetInhabited, relation } = answer;
    const name = isExpedition() || (isAtPlatform() && !targetInhabited) ? t('open_sea') : targetInhabited ? escape(targetPlanet.name) : t('free_location');
    const owner = relation && relation !== 'own' ? escape(targetPlayerName) : relation === 'own' ? t('yours') : '';

    return `<p class="who r-${relation ?? 'free'}"><i>${icon(RELATION_ICONS[relation ?? 'free'])}</i><b>${name}</b> ${owner}</p>${answer.notice ? `<p class="t no">${answer.notice}</p>` : ''}`;
}

function missions() {
    if (!hasTarget() || !answer) return '';

    return `<h2>${t('mission')}</h2><div class="missions">${answer.missions.map((mission) => {
        const { type, possible } = mission;

        return button('mission', `<img src="${objectImage(MISSION_IMAGES[type])}" alt="">${t(`missions.${type}`)}`, {
            value: type,
            style: possible ? '' : 'off',
            'aria-pressed': plan.mission === type ? 'true' : 'false',
            title: possible ? null : reasonAgainst(mission),
        });
    }).join('')}</div>`;
}

function hours() {
    const isDefense = plan.mission === JOINT_DEFENSE;
    if (!isDefense && plan.mission !== EXPEDITION) return '';

    const options = isDefense ? HOURS_OF_DEFENSE : Array.from({ length: port().expeditions.hours }, (_, index) => index + 1);

    return `<h2>${t(isDefense ? 'hours_defending' : 'hours_exploring')}</h2><div class="hours">${options.map((value) => button('hours', value, {
        value, style: 'plate', 'aria-pressed': plan.hours === value ? 'true' : 'false',
    })).join('')}</div>`;
}

function cargo() {
    const room = cargoRoom();
    if (!room || plan.mission === RECON) return '';

    const rows = RESOURCES.map((name, index) => `<div class="ln"><img src="${picture(name)}" alt=""><span>${t(name)}<small>${short(stock(index))}</small></span>
        <input type="number" inputmode="numeric" min="0" max="${Math.floor(stock(index))}" placeholder="0" value="${plan.cargo[index] || ''}" data-plan="cargo:${index}" aria-label="${t(name)}">
        ${button('load', t('all'), { value: index, style: 'plate' })}</div>`).join('');

    return `<h2>${t('cargo')}</h2><div class="load">${rows}</div>
        <div class="meter" style="--p:${Math.min(100, (loaded() / room) * 100)}%"></div>
        <div class="room-left"><span>${t('cargo_of', { used: short(loaded()), total: short(room) })}</span>
            ${button('load', t('load_all'), { value: 'all', style: 'plate' })}${button('load', t('empty'), { value: 'none', style: 'plate' })}</div>`;
}

function journey() {
    const current = trip();
    if (!current) return shipCount() ? '' : `<p class="t">${t('choose_ships_use')}</p>`;

    const { trip: { speeds }, platform } = answer;
    const arrival = now() + current.duration;
    const step = speeds[0].speed;

    return `<h2>${t('trip')}</h2>
        <div class="speed"><label for="sc-speed">${t('speed')}</label><input type="range" id="sc-speed" min="${step}" max="100" step="${step}" value="${plan.speed}" data-plan="speed"><b>${plan.speed}%</b></div>
        ${platform && arrival >= platform.expiresAt ? `<p class="t no">${t('platform_leaves_first', { time: clock(platform.expiresAt) })}</p>` : ''}
        ${line(t('arrives'), `${clock(arrival)} <small>${duration(current.duration)}</small>`, { image: picture('time') })}
        ${comesBack() ? line(t('back_home'), clock(arrival + staysFor() + current.duration), { image: picture('time') }) : line(t('stays_there'), '')}
        ${line(t('fuel_needed'), number(current.fuel), { image: picture('fuel'), style: current.fuel > stock(2) ? 'no' : '' })}
        ${AGGRESSIVE.includes(plan.mission) && !platform ? `<label class="check"><input type="checkbox" data-plan="escort" ${plan.escort ? 'checked' : ''}><span>${t('return_if_empty')}</span></label>` : ''}`;
}

function signature() {
    const problem = obstacle();
    const current = trip();
    const summary = problem ?? (current && !outdated ? t('arrives_with', { time: clock(now() + current.duration), fuel: number(current.fuel) }) : t('calculating'));
    const isAttack = AGGRESSIVE.includes(plan.mission);
    const count = shipCount();

    // On phones the order is further down, below the ships.
    if (count && problem && !(hasTarget() && plan.mission)) {
        return `<p>${problem}</p>${button('to-order', t(hasTarget() ? 'to_mission' : 'to_target'), { style: 'go' })}`;
    }

    return `<p class="${problem ? '' : 'ok'}">${summary}</p>
        ${button('send', `${icon('send')}${t(isAttack ? 'launch' : 'send_ships', { count: number(count) })}`, { style: `go ${isAttack ? 'red' : ''}`, disabled: Boolean(problem) || outdated || !current })}`;
}

/* ---------- at sea ---------- */

const fleets = () => operations().filter(({ kind }) => kind === 'fleet');

function leg(operation) {
    const { from, to, end, start, home, units, unitCount, cargo: load, status, holding, recallable, id, key } = operation;
    const { image } = describe(operation);
    const carried = load ? RESOURCES.map((name, index) => (load[index] > 0 ? `<span><img src="${picture(name)}" alt="${t(name)}">${short(load[index])}</span>` : '')).join('') : '';
    const crew = units
        ? units.map(({ object, name, amount }) => `<span title="${name}"><img src="${objectImage(object)}" alt="${name}">${short(amount)}</span>`).join('')
        : `<span>${t('ships_seen', { count: number(unitCount) })}</span>`;
    const hostile = status === 'hostile';

    return `<article class="leg ${hostile ? 'hostile' : ''}" data-key="${key}">
        <header><img src="${image}" alt=""><div><b>${fleetName(operation)}</b><small>${t(holding ? 'leaves_at' : 'arrives_at', { time: clock(end) })}${home ? `, ${t('home_at', { time: clock(home) })}` : ''}</small></div>${timeLeft(end, 'time')}</header>
        <div class="way"><span><b>${placeName(from)}</b><small>${from.coordinates}</small></span>
            <i data-start="${start}" data-until="${end}" style="--p:${progress(start, end)}%">${icon('ship')}</i>
            <span><b>${placeName(to)}</b><small>${to.coordinates}</small></span></div>
        <div class="crew">${crew}${carried ? `<em>${carried}</em>` : ''}</div>
        <footer>${hostile ? link(evacuationUrl(operation), `${icon('anchor')}${t('move_fleet')}`, { style: 'go' }) : ''}
            ${recallable ? button('recall', `${icon('arrow-back-up')}${t('recall')}`, { value: id, style: 'plate' }) : ''}
            ${operation.canInvite ? button('dossier', `${icon('users')}${t('invite')}`, { value: `invite:${key}`, style: 'plate' }) : ''}
            ${button('operation', t('details'), { value: key, style: 'plate' })}</footer></article>`;
}

function atSea() {
    const list = fleets();

    return `<div class="legs">${list.map(leg).join('') || `<p class="nothing">${t('no_fleets')}</p>`}</div>`;
}

/* ---------- screen ---------- */

function bar() {
    const { fleetSlots } = store.state;
    const { retreat } = port();
    const tab = (name, label) => button('screen', label, { value: name, style: 'plate', 'aria-pressed': screen === name ? 'true' : 'false' });

    const threat = fleets().find(({ status }) => status === 'hostile');
    const alarm = threat ? button('operation', `${icon('alert-triangle')}${t('hostile_fleet')} ${timeLeft(threat.end)}`, { value: threat.key, style: 'plate alarm' }) : '';

    return `<div class="bar" style="--im:url(${picture('headers/fleet1')})">
        <div class="seg">${tab('port', t('send_fleet'))}${tab('sea', `${t('at_sea')} <em>${fleets().length}</em>`)}</div>
        <p>${t('slots', { used: fleetSlots.used, max: fleetSlots.max })}</p>
        ${alarm}        ${button('dossier', `${icon('shield')}<span>${t('escape')}: ${retreat.ratio ? `${retreat.ratio}:1` : t('never')}</span>`, { value: 'escape', style: 'plate', 'aria-label': t('escape') })}</div>`;
}

const markup = () => (screen === 'sea'
    ? `<div class="fleet sea">${bar()}<div class="yard">${atSea()}</div></div>`
    : `<div class="fleet">${bar()}<div class="yard">${ships()}</div>
        <section class="paper" aria-label="${t('order')}"><div class="doc"><div>${destination()}${missions()}</div><div>${hours()}${cargo()}${journey()}</div></div>
            <div class="sign">${signature()}</div></section></div>`);

let drawn = null;

export function draw() {
    const root = $('#sc-base');
    const key = [screen, store.state.base.id].join();

    if (drawn === key) patch(root, markup());
    else drawScreen(root, key, markup());
    drawn = key;
}

/* ---------- what the player does ---------- */

/** Another choice of ships, target or mission: the trip changes. */
function change(options) {
    trimCargo();
    check(options);
    draw();
}

function setTarget(target, options) {
    Object.assign(plan.target, target);
    plan.joint = 0;
    change({ keepMission: false, ...options });
}

function resetPlan() {
    Object.assign(plan, { ships: {}, cargo: [0, 0, 0], joint: 0, escort: false });
    answer = null;
}

export const actions = {
    screen(name) {
        screen = name;
        closeDossier();
        history.replaceState(null, '', name === 'sea' ? urls.movement : urls.fleet);
        draw();
    },

    'to-order': () => $(hasTarget() ? '.missions' : '.places').scrollIntoView({ behavior: 'smooth', block: 'center' }),

    ship(id) {
        const { amount } = inPort(id);
        plan.ships[id] = plan.ships[id] ? 0 : amount;
        change();
    },

    pick(group) {
        port().ships.forEach(({ id, amount, cargo: room, group: own }) => {
            const wanted = { all: true, none: false, warships: own === 'warships', cargo: own === 'support' && [202, 203].includes(id) && room > 0 }[group];
            if (wanted) plan.ships[id] = amount;
            else if (group === 'none') plan.ships[id] = 0;
        });
        change();
    },

    formation(id) {
        const { ships: saved, name } = port().formations.find((formation) => formation.id === Number(id));
        const isShort = port().ships.some((ship) => (saved[ship.id] ?? 0) > ship.amount);
        port().ships.forEach((ship) => { plan.ships[ship.id] = Math.min(saved[ship.id] ?? 0, ship.amount); });
        if (isShort) toast(t('formation_short', { name }));
        closeDossier();
        change();
    },

    'delete-formation': (id) => send(`${urls.formations}/${id}`, { _method: 'DELETE' }, () => toast(t('formation_deleted'))),

    to(value) {
        const [continent, region, location, type] = value.split(':').map(Number);
        setTarget({ continent, region, location, type });
    },

    joint(id) {
        const { target: [continent, region, location], type } = port().jointAttacks.find((attack) => attack.id === Number(id));
        setTarget({ continent, region, location, type });
        plan.joint = Number(id);
        change({ keepMission: false });
    },

    type: (type) => setTarget({ type: Number(type) }),

    mission(type) {
        const mission = answer.missions.find((item) => item.type === Number(type));
        if (!mission.possible) {
            toast(shipCount() || mission.reason ? new DOMParser().parseFromString(reasonAgainst(mission), 'text/html').body.textContent : t('choose_ships'));
            return;
        }
        plan.mission = mission.type;
        plan.hours = mission.type === EXPEDITION ? Math.max(1, Math.min(plan.hours, port().expeditions.hours)) : 1;
        change();
    },

    hours(value) {
        plan.hours = Number(value);
        change();
    },

    load(index) {
        if (index === 'none') plan.cargo = [0, 0, 0];
        else if (index === 'all') loadAll();
        else plan.cargo[index] = mostOf(Number(index));
        draw();
    },

    send() {
        const [metal, crystal, deuterium] = plan.cargo;
        send(urls.sendFleet, {
            ...targetData(), ...shipData(), mission: plan.mission, metal, crystal, deuterium, speed: plan.speed / 10,
            holdingtime: staysFor() / 3600, retreatAfterDefenderRetreat: plan.escort ? 1 : 0,
        }, () => {
            resetPlan();
            actions.screen('sea');
            toast(t('fleet_sent'));
        });
    },

    escape: (ratio) => send(urls.retreat, { tacticalRetreatState: ratio }, () => {
        closeDossier();
        toast(t('saved'));
    }),
};

export const forms = {
    formation(form) {
        const data = Object.fromEntries(chosen().map(({ id }) => [`ship[${id}]`, plan.ships[id]]));
        send(urls.formations, { template_name: form.elements.name.value, ...data }, () => {
            openDossier('formations');
            toast(t('formation_saved'));
        });
    },

    invite(form) {
        const names = [...form.querySelectorAll('input[name=comrade]:checked')].map(({ value }) => value);
        const others = form.elements.others.value.split(/[,;]/).map((name) => name.trim()).filter(Boolean);
        send(urls.jointAttack, { fleetID: form.elements.fleet.value, groupname: form.elements.name.value, unionUsers: [...names, ...others].join(';') }, () => {
            closeDossier();
            toast(t('invited'));
        });
    },
};

/** Reacts to the fields of the plan while the player types. */
export function onInput(field, isFinal) {
    const [name, key] = field.dataset.plan.split(':');
    const value = Math.min(Number(field.max || Infinity), Math.max(0, Math.floor(Number(field.value) || 0)));

    if (name === 'escort') {
        plan.escort = field.checked;
    } else if (name === 'speed') {
        plan.speed = value;
        draw();
    } else if (name === 'cargo') {
        plan.cargo[key] = Math.min(value, Math.max(0, cargoRoom() - loaded() + plan.cargo[key]));
        draw();
    } else if (name === 'ship' && plan.ships[key] !== value) {
        plan.ships[key] = value;
        change();
    } else if (name === 'target' && plan.target[key] !== (value || '')) {
        // Off the coast there is nothing but the platform and its wreckage.
        const wasAtPlatform = isAtPlatform();
        const type = key !== 'location' || (value === port().world.platform) === wasAtPlatform ? {} : { type: wasAtPlatform ? BASE : PLATFORM };
        setTarget({ [key]: value || '', ...type });
    }

    if (isFinal && field.type === 'number') {
        const final = { cargo: plan.cargo[key], ship: plan.ships[key], target: plan.target[key] }[name];
        field.value = final || '';
    }
}

/* ---------- dossiers ---------- */

register({
    formations() {
        const { formations } = port();
        const rows = formations.map(({ id, name, ships: saved }) => `<div class="ln tall"><span><b>${escape(name)}</b><br>
            <small>${port().ships.filter((ship) => saved[ship.id] > 0).map((ship) => `${number(saved[ship.id])} ${ship.name}`).join(', ')}</small></span>
            ${button('formation', t('use'), { value: id, style: 'plate' })}${button('delete-formation', icon('x'), { value: id, style: 'plate sq', 'aria-label': t('delete', { name: escape(name) }) })}</div>`).join('');

        return {
            body: `${heading(t('formations'), t('formations_use'))}${rows}`,
            foot: shipCount()
                ? `<form class="pick" data-form="formation"><input type="text" name="name" maxlength="30" required placeholder="${t('formation_name')}" value="${escape(dossier.input.formation ?? '')}" data-input="formation" aria-label="${t('formation_name')}"><button class="go">${t('save_ships')}</button></form>`
                : `<p class="ok">${t('formation_empty')}</p>`,
        };
    },

    invite(key) {
        const operation = fleets().find((item) => item.key === key);
        if (!operation) return null;

        const comrades = port().comrades.map((name) => `<label class="check"><input type="checkbox" name="comrade" value="${escape(name)}"><span>${escape(name)}</span></label>`).join('');

        return {
            body: `${heading(t('joint_attack'), t('joint_use', { place: placeName(operation.to) }))}
                <form id="sc-invite" data-form="invite"><input type="hidden" name="fleet" value="${operation.id}">
                <h2>${t('name')}</h2><div class="pick"><input type="text" name="name" maxlength="50" value="${escape(dossier.input.name ?? `${t('joint_attack')} ${operation.to.coordinates}`)}" data-input="name" aria-label="${t('name')}"></div>
                <h2>${t('comrades')}</h2>${comrades || `<p class="t">${t('no_comrades')}</p>`}
                <h2>${t('other_players')}</h2><div class="pick"><input type="text" name="others" placeholder="${t('other_players_hint')}" value="${escape(dossier.input.others ?? '')}" data-input="others" aria-label="${t('other_players')}"></div></form>`,
            foot: `<button class="go" form="sc-invite">${t('send_invitations')}</button>`,
        };
    },

    escape() {
        const { ratio, fuel, admiral } = port().retreat;
        const option = (value, text, disabled = false) => button('escape', `<b>${value ? `${value}:1` : t('never')}</b><small>${text}</small>`, {
            value, style: 'option', disabled, 'aria-pressed': ratio === value ? 'true' : 'false',
        });

        return {
            body: `${heading(t('escape'), t('escape_use'))}<div class="options">${option(0, t('escape_never'))}${option(5, t('escape_at', { ratio: 5 }))}
                ${option(3, admiral ? t('escape_at', { ratio: 3 }) : t('needs_admiral'), !admiral)}</div>
                ${line(t('escape_fuel'), number(fuel), { image: picture('fuel') })}`,
        };
    },
});

/* ---------- start ---------- */

let baseId = store.state.base.id;

/** New state arrived from the server. */
export function update() {
    if (store.state.base.id !== baseId) {
        baseId = store.state.base.id;
        resetPlan();
    }
    trim();
    // The answer about the trip stays valid, only its times move on.
    draw();
    if (hasTarget() && !answer) check({ keepMission: false });
}

/** Fills in what a link from another page asks for. */
export function start() {
    const query = new URLSearchParams(location.search);
    const numberIn = (name) => Number(query.get(name)) || 0;

    if (query.has('evacuate')) {
        const refuge = store.state.bases.find((base) => !base.current);
        port().ships.forEach(({ id, amount }) => { plan.ships[id] = amount; });
        if (refuge) {
            Object.assign(plan, { target: place(refuge.coordinates, refuge.outpost ? OUTPOST : BASE), mission: DEPLOYMENT });
            evacuating = true;
            check();
        } else {
            toast(t('no_refuge'));
        }
    } else if (numberIn('galaxy') && numberIn('system') && numberIn('position')) {
        plan.target = { continent: numberIn('galaxy'), region: numberIn('system'), location: numberIn('position'), type: numberIn('type') || BASE };
        plan.mission = numberIn('mission') || null;

        // Some missions always need the same ships.
        const { probes } = port();
        const needed = { [RECON]: [SHIPS.probe, probes], [SETTLE]: [SHIPS.settler, 1], [SALVAGE]: [isExpedition() ? SHIPS.pathfinder : SHIPS.salvager, Infinity] }[plan.mission];
        if (needed) {
            const [id, count] = needed;
            plan.ships[id] = Math.min(count, inPort(id)?.amount ?? 0);
        }
        if (query.has('all')) port().ships.forEach(({ id, amount }) => { plan.ships[id] = amount; });
        check({ keepMission: Boolean(plan.mission) });
    }
    if (location.search) history.replaceState(null, '', location.pathname);
}

/** Times until arrival are counted from now, so they move while the player is thinking. */
setInterval(() => {
    if (store.state.port && screen === 'port' && trip() && !outdated) draw();
}, 15000);

