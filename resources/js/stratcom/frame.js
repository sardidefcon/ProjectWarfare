/** What surrounds every page: top bar, operations and navigation. */

import { countdown, duration, escape, number, short } from './format.js';
import { mug } from './looks.js';
import { questButton } from './quests.js';
import { menu, now, operations, RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, icon, link, objectImage, picture, progress, timeLeft } from './ui.js';

/** Those marked as wide have no room on phones, where "more" and the top bar lead to them. */
const TABS = [
    { name: 'base', screen: 'industry' },
    { name: 'arsenal', screen: 'arsenal' },
    { name: 'research', screen: 'research' },
    { name: 'map' },
    { name: 'fleet' },
    { name: 'market' },
    { name: 'reports', wide: true, count: 'messages' },
    { name: 'alliance', wide: true, count: 'applications' },
];

/** Picture of a fleet, by the type of its mission. */
export const MISSION_IMAGES = {
    1: 'cruiser', 2: 'cruiser', 3: 'large_cargo', 4: 'small_cargo', 5: 'battle_ship', 6: 'espionage_probe',
    7: 'colony_ship', 8: 'recycler', 9: 'deathstar', 10: 'interplanetary_missile', 15: 'pathfinder',
};

/** How the owner of a place is marked, by relation to the player. */
export const RELATION_ICONS = { own: 'flag', ally: 'shield', neutral: 'user', free: 'plus', climate: 'map-pin', pirate: 'rig', wreck: 'package', installation: 'monument' };

/** The great installations in the middle of some regions, by type. */
export const INSTALLATION_ICONS = { radar: 'radar', open_pit_mine: 'pick', fortress: 'castle', nuclear_plant: 'radioactive' };

export const placeName = ({ name, coordinates }) => (name ? escape(name) : t('location', { coordinates }));

/** The five officers and how long they stay. A single frame of gold surrounds them while all of them work. */
function staffBar() {
    const { officers } = store.state.player;
    const people = officers.map(({ key, name, until }) => {
        const left = until ? duration(until - now()) : t('not_hired');

        return link(`${urls.officers}?open=${key}`, `<img src="${picture(`staff/${key}`)}" alt="">${until ? `<small>${left}</small>` : ''}`, {
            style: until ? '' : 'away', title: `${name}: ${left}`, 'aria-label': `${name}: ${left}`,
        });
    }).join('');

    return `<div class="crew ${officers.every(({ until }) => until) ? 'full' : ''}">${people}</div>`;
}

export function drawTop() {
    const { base, bases, resources, player, underAttack, counts } = store.state;
    const { energy } = resources;
    const alone = bases.length < 2;

    const stores = RESOURCES.map((name, index) => button('resource', `<img src="${picture(name)}" alt="${t(name)}"><b></b><small></small><i></i>`, {
        value: index, id: `sc-resource-${index}`,
    })).join('');

    const load = energy.produced > 0 ? Math.min(100, (energy.used / energy.produced) * 100) : 100;
    const electricity = button('resource', `<img src="${picture('electricity')}" alt="${t('electricity')}">
        <b>${energy.free > 0 ? '+' : ''}${short(energy.free)}</b>
        <small>${t('used_of', { used: short(energy.used), total: short(energy.produced) })}</small><i style="--p:${load}%"></i>`, {
        value: 3, style: energy.free < 0 ? 'low' : '',
    });

    const influence = button('resource', `<img src="${picture('influence')}" alt="${t('influence')}"><b>${short(player.influence)}</b><small>${t('influence')}</small><i></i><em aria-hidden="true">+</em>`, {
        value: 4, style: 'inf',
    });

    const waiting = counts.chat + counts.buddies + counts.applications;
    const badge = (count) => (count ? `<em>${count}</em>` : '');

    // With several bases, wide screens show them all in a row instead of the selector.
    $('#sc-app').classList.toggle('many', !alone);

    $('#sc-top').classList.toggle('alarm', underAttack);
    $('#sc-top').innerHTML = `
        ${link(urls.industry, '<img src="/img/interface/emblem.png" alt=""><span>STRATCOM</span>', { style: 'brand', 'data-screen': 'industry' })}
        <div class="where">
            ${alone ? '' : button('step-base', icon('chevron-left'), { value: -1, style: 'arr', 'aria-label': t('previous_base') })}
            ${button('bases', `<img src="${base.image}" alt=""><span><b>${escape(base.name)}</b><small>${base.coordinates} · ${base.climate}</small></span>`, { style: 'cur', 'aria-label': t('all_bases') })}
            ${alone ? '' : button('step-base', icon('chevron-right'), { value: 1, style: 'arr', 'aria-label': t('next_base') })}
        </div>
        <div class="res">${stores}${electricity}${influence}</div>
        <div class="me">
            ${link(urls.reports, `<img src="${picture('reports')}" alt="${t('reports')}">${badge(counts.messages)}`, { style: 'mail' })}
            ${questButton()}
            ${staffBar()}
            ${button('menu', `${mug(store.state.player.look)}<span class="sr">${t('menu')}</span>${badge(waiting)}`, { style: 'av' })}
        </div>`;

    drawStock();
}

/** The only part of the bar that changes every second. */
export function drawStock() {
    const { perHour, storage } = store.state.resources;

    RESOURCES.forEach((_, index) => {
        const element = $(`#sc-resource-${index}`);
        const amount = stock(index);
        const [, value, rate, bar] = element.children;

        value.textContent = short(amount);
        rate.textContent = t('per_hour', { amount: short(perHour[index]) });
        bar.style.setProperty('--p', `${Math.min(100, (amount / Math.max(1, storage[index])) * 100)}%`);
        element.className = amount >= storage[index] ? 'full' : '';
    });
}

/** All bases with their resources and what they are building. Only wide screens show it. */
export function drawBases() {
    const { bases } = store.state;
    const element = $('#sc-bases');
    const scrolled = element.scrollLeft;

    element.innerHTML = bases.map((base) => {
        const status = base.building
            ? `<small class="busy">${base.building.name} ${base.building.level} · ${timeLeft(base.building.end)}</small>`
            : `<small class="idle">${t('builders_free')}</small>`;
        const amounts = RESOURCES.map((name, index) =>
            `<span><img src="${picture(name)}" alt="${t(name)}">${short(base.current ? stock(index) : base.stock[index])}</span>`).join('');

        // The current base leads to its details, as there is nowhere to go.
        return button(base.current ? 'dossier' : 'go-base', `<img src="${base.image}" alt="">
            <span class="tx"><b>${escape(base.name)}${base.wreck ? icon('alert-triangle') : ''}</b>${status}<span class="rs">${amounts}</span></span>`, {
            value: base.current ? 'details' : base.id, 'aria-current': base.current ? 'true' : null,
        });
    }).join('') + link(urls.bases, icon('list'), { style: 'all', 'aria-label': t('open_table'), title: t('open_table') });
    element.scrollLeft = scrolled;
}

export function drawDock(screen) {
    const { counts, player } = store.state;
    const { tab } = $('#sc-app').dataset;
    const current = tab === 'base' && TABS.some(({ name }) => name === screen) ? screen : tab;

    const tabs = TABS.map(({ name, screen: target, wide, count }) => {
        return link(urls[target ?? name], `<img src="${picture(name)}" alt="">${t(name)}${count && counts[count] ? `<em>${counts[count]}</em>` : ''}`, {
            style: wide ? 'wide' : '', 'aria-current': name === current ? 'page' : null, 'data-screen': target,
        });
    }).join('');
    const isElsewhere = !current || TABS.some(({ name, wide }) => wide && name === current);
    const more = button('menu', `<img src="${picture('more')}" alt="">${t('more_places')}`, { style: `more ${isElsewhere ? 'on' : ''}` });

    $('#sc-dock').innerHTML = `
        <div class="tabs">${tabs}${more}</div>
        <div class="quick">
            ${discord('plate')}
            ${link(urls.ranking, `${icon('trophy')}<span class="w">${player.rank ? t('rank', { rank: number(player.rank) }) : t('ranking')}</span>`, { style: 'plate', 'aria-label': t('ranking') })}
            ${button('menu', `${icon('list')}<span class="w">${t('menu')}</span>`, { style: 'plate', 'aria-label': t('menu') })}
        </div>`;
}

/** What a fleet is doing. */
export function fleetName({ status, mission, returning, holding, drill }) {
    const name = status === 'hostile' && !drill ? t('hostile_fleet') : mission;

    return returning ? t('returning', { mission: name }) : holding ? t('holding', { mission: name }) : name;
}

/** Where to take the ships and resources of a base out of reach of a hostile fleet. */
export function evacuationUrl({ to, drill }) {
    if (drill) return drill;

    const base = store.state.bases.find(({ coordinates, outpost }) => coordinates === to.coordinates && outpost === (to.type === 3));

    return `${urls.fleet}?evacuate=1${base ? `&cp=${base.id}` : ''}`;
}

/** Title, subtitle, picture and times of an operation. */
export function describe(operation) {
    if (operation.kind === 'fleet') {
        const { status, from, to, type } = operation;

        return {
            title: fleetName(operation),
            subtitle: `${placeName(from)} → ${placeName(to)}`,
            image: objectImage(MISSION_IMAGES[type] ?? 'cruiser'),
            start: operation.start,
            hostile: status === 'hostile',
        };
    }

    const where = operation.base ? t('at_base', { base: escape(operation.base) }) : '';
    const what = operation.kind === 'units'
        ? where
        : t(operation.downgrade ? 'demolishing_to' : 'to_level', { level: operation.level });

    return {
        title: operation.kind === 'units' ? `${number(operation.amount)} × ${operation.name}` : operation.name,
        subtitle: what,
        image: objectImage(operation.object),
        start: (operation.end ?? 0) - operation.duration,
        hostile: false,
    };
}

function operationTag(operation, style = '', extra = '') {
    const { title, subtitle, image, start, hostile } = describe(operation);
    const end = operation.end;
    const running = end !== null && now() >= start;

    return button(extra ? 'operations' : 'operation', `<img src="${image}" alt="">
        <span><b>${title}</b><small>${subtitle}</small></span>
        ${end === null ? `<small class="wait">${t('queued')}</small>` : timeLeft(end, 'time')}${extra}
        ${running ? `<i data-start="${start}" data-until="${end}" style="--p:${progress(start, end)}%"></i>` : ''}`, {
        value: operation.key, style: `tag ${hostile ? 'hostile' : ''} ${style}`,
    });
}

const idleTag = (title, subtitle, image, url, extra) => link(url, `<img src="${objectImage(image)}" alt="">
    <span><b>${t(title)}</b><small>${t(subtitle)}</small></span>${icon('plus')}`, { style: 'tag idle', ...extra });

/** Teams that could be working. */
function idleTags() {
    const { queues, base, player } = store.state;
    if (player.vacation) return [];

    const tags = [];
    if (!queues.build.length) {
        tags.push(idleTag('builders_free', 'choose_building', 'robot_factory', urls.industry, { 'data-dossier': 'suggestions' }));
    }
    if (!queues.research.length && !base.outpost) {
        tags.push(idleTag('laboratory_free', 'choose_research', 'research_lab', urls.research, { 'data-screen': 'research' }));
    }
    if (!queues.units.length) {
        tags.push(idleTag('arsenal_free', 'build_ships', 'shipyard', urls.arsenal, { 'data-screen': 'arsenal' }));
    }

    return tags;
}

function attackBlockTag() {
    const { attackBlock } = store.state;
    if (!attackBlock) return [];

    return [`<div class="tag idle"><img src="${objectImage('small_shield_dome')}" alt="">
        <span><b>${t('attack_block')}</b><small>${countdown(attackBlock - now())}</small></span></div>`];
}

/** The change of class that the campaign gives, while it can be used. */
function classChangeTag() {
    const { classChangeUntil: until } = store.state.player;
    if (!until || until <= now()) return [];

    return [link(urls.classes, `<img src="${picture('classes/warrior')}" alt=""><span><b>${t('commander.gift')}</b><small>${t('commander.gift_ends')} ${timeLeft(until)}</small></span>`, { style: 'tag gift' })];
}

/** Some servers ask to confirm the email address, which can wait for some hours. */
function confirmEmailTag() {
    const { confirmEmailBy: until } = store.state.player;
    if (!until) return [];

    return [link(urls.confirmEmail, `${icon('mail')}<span><b>${t('confirm_email')}</b><small>${t('confirm_email_left')} ${timeLeft(until)}</small></span>`, { style: 'tag gift' })];
}

/** To the place where the players meet, outside the game. */
export const discord = (style, label = 'Discord') => (urls.discord
    ? link(urls.discord, `${icon('discord')}<span class="w">${label}</span>`, { style, target: '_blank', rel: 'noopener', 'aria-label': t('discord') })
    : '');

export const operationList = () => [...attackBlockTag(), ...confirmEmailTag(), ...operations().map((operation) => operationTag(operation)), ...classChangeTag(), ...idleTags()].join('');

export function drawOperations() {
    const element = $('#sc-ops');
    const scrolled = element.scrollLeft;
    const [first] = operations();
    const idle = idleTags().length;

    // Phones only have room for the most urgent one, which opens the whole list.
    const others = operations().length - 1 + idle;
    const more = `<span class="more">${others > 0 ? `+${others}` : ''}${icon('chevron-up')}</span>`;
    const summary = first
        ? operationTag(first, 'sum', more)
        : button('operations', `<img src="${objectImage('robot_factory')}" alt="">
            <span><b>${t('nothing_running')}</b><small>${t('teams_free', { count: idle })}</small></span>${icon('chevron-up')}`, { style: 'tag sum idle' });

    element.innerHTML = operationList() + summary;
    element.scrollLeft = scrolled;
}

/** The whole menu, for the commander's dossier. */
export function menuSections() {
    const { counts, token } = store.state;
    const badge = ({ count }) => (count && counts[count] ? `<em>${counts[count]}</em>` : '');

    return menu.map(({ title, items }) => {
        const pictures = items.filter(({ image }) => image)
            .map((item) => link(item.url, `<img src="${item.image}" alt=""><span>${item.label}</span>`)).join('');
        const links = items.filter(({ image }) => !image).map((item) => (item.post
            ? `<form method="post" action="${item.url}"><input type="hidden" name="_token" value="${token}"><button class="plate">${item.label}</button></form>`
            : link(item.url, item.label + badge(item), { style: 'plate' }))).join('');

        return `<h2>${title}</h2>${pictures ? `<div class="tiles">${pictures}</div>` : ''}${links ? `<div class="links">${links}</div>` : ''}`;
    }).join('');
}

