/** What surrounds every page: top bar, operations and navigation. */

import { countdown, escape, number, short } from './format.js';
import { menu, now, operations, RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, icon, link, objectImage, picture, progress, timeLeft } from './ui.js';

const TABS = ['base', 'map', 'fleet', 'reports', 'alliance'];

/** Picture of a fleet, by the type of its mission. */
const MISSION_IMAGES = {
    1: 'cruiser', 2: 'cruiser', 3: 'large_cargo', 4: 'small_cargo', 5: 'battle_ship', 6: 'espionage_probe',
    7: 'colony_ship', 8: 'recycler', 9: 'deathstar', 10: 'interplanetary_missile', 15: 'pathfinder',
};

export const placeName = ({ name, coordinates }) => (name ? escape(name) : t('location', { coordinates }));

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

    const waiting = counts.chat + counts.buddies;

    $('#sc-top').classList.toggle('alarm', underAttack);
    $('#sc-top').innerHTML = `
        ${link(urls.industry, '<img src="/img/interface/emblem.png" alt=""><span>STRATCOM</span>', { style: 'brand', 'data-screen': 'industry' })}
        <div class="where">
            ${alone ? '' : button('step-base', icon('chevron-left'), { value: -1, style: 'arr', 'aria-label': t('previous_base') })}
            ${button('bases', `<img src="${base.image}" alt=""><span><b>${escape(base.name)}</b><small>${base.coordinates} · ${base.climate}</small></span>`, { style: 'cur', 'aria-label': t('all_bases') })}
            ${alone ? '' : button('step-base', icon('chevron-right'), { value: 1, style: 'arr', 'aria-label': t('next_base') })}
        </div>
        <div class="res">${stores}${electricity}</div>
        <div class="me">
            ${link(urls.officers, `<img src="${picture('influence')}" alt="${t('influence')}">${short(player.influence)}`, { style: 'inf' })}
            ${button('menu', `<img src="${picture('headers/commander')}" alt="${t('menu')}">${waiting ? `<em>${waiting}</em>` : ''}`, { style: 'av' })}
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

export function drawDock(screen) {
    const { counts } = store.state;
    const current = $('#sc-app').dataset.tab;
    const quick = (url, image, name, extra = {}) =>
        link(url, `${icon(image)}<span class="w">${t(name)}</span>`, { style: 'plate', 'aria-label': t(name), ...extra });

    const tabs = TABS.map((tab) => {
        const badge = tab === 'reports' && counts.messages ? `<em>${counts.messages}</em>` : '';
        const target = tab === 'base' ? { 'data-screen': 'industry' } : {};

        return link(urls[tab === 'base' ? 'industry' : tab], `<img src="${picture(tab)}" alt="">${t(tab)}${badge}`, {
            'aria-current': tab === current ? 'page' : null, ...target,
        });
    }).join('');

    $('#sc-dock').innerHTML = `
        <div class="quick">
            ${quick(urls.arsenal, 'anchor', 'arsenal', { 'data-screen': 'arsenal', 'aria-current': screen === 'arsenal' ? 'page' : null })}
            ${quick(urls.research, 'world', 'research', { 'data-screen': 'research', 'aria-current': screen === 'research' ? 'page' : null })}
        </div>
        <div class="tabs">${tabs}</div>
        <div class="quick">
            ${quick(urls.ranking, 'trophy', 'ranking')}
            ${button('menu', `${icon('list')}<span class="w">${t('menu')}</span>`, { style: 'plate', 'aria-label': t('menu') })}
        </div>`;
}

/** Title, subtitle, picture and times of an operation. */
export function describe(operation) {
    if (operation.kind === 'fleet') {
        const { status, mission, returning, holding, from, to, type } = operation;
        const hostile = status === 'hostile';
        const name = hostile ? t('hostile_fleet') : mission;

        return {
            title: returning ? t('returning', { mission: name }) : holding ? t('holding', { mission: name }) : name,
            subtitle: `${placeName(from)} → ${placeName(to)}`,
            image: objectImage(MISSION_IMAGES[type] ?? 'cruiser'),
            start: operation.start,
            hostile,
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

export const operationList = () => [...attackBlockTag(), ...operations().map((operation) => operationTag(operation)), ...idleTags()].join('');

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

