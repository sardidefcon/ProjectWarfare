/** The screens of a base: its three painted zones, the Naval Arsenal and the research. */

import { duration, escape, number, short } from './format.js';
import { affordable, RESOURCES, shortage, stock, store, t, urls } from './store.js';
import { $, $$, button, icon, link, objectImage, picture, timeLeft } from './ui.js';

export const ZONES = ['industry', 'harbor', 'defenses'];
const SCENE = { width: 2000, height: 857 };

/** Part of the scene that is in the middle at first, from 0 (left) to 1 (right). */
const FOCUS = { industry: 0.58, harbor: 0.6, defenses: 0.6 };

/** From this size on, the command panel and the row of bases are in sight. The styles use the same one. */
export const WIDE = window.matchMedia('(min-width: 1200px) and (min-height: 620px)');

export const view = { screen: 'industry', list: false, panel: true };

const element = () => $('#sc-base');
let drawn = '';

export const objectsIn = (group) => Object.entries(store.state.objects).filter(([, object]) => object.group === group);

/** The order in progress for a building or research. */
export const orderFor = (machineName) => {
    const { build, research, units } = store.state.queues;

    return [...build, ...research, ...units].find((item) => item.object === machineName);
};

/** Whether an upgrade could be ordered this very moment. */
export const canOrder = (object) => object.ready && !object.blocked && !shortage(object.price, object);

const box = ([x, y, width, height]) =>
    `left:${(x / SCENE.width) * 100}%;top:${(y / SCENE.height) * 100}%;width:${(width / SCENE.width) * 100}%;height:${(height / SCENE.height) * 100}%`;

function marker(machineName, position) {
    const object = store.state.objects[machineName];
    if (!object) return '';

    const isUnit = object.kind === 'unit';
    const order = isUnit ? null : orderFor(machineName);
    const upgradable = !isUnit && object.level > 0 && canOrder(object);
    const amount = isUnit ? number(object.amount) : object.level || icon('plus');
    const exists = isUnit ? object.amount > 0 : object.level > 0;
    const status = isUnit ? t('in_position', { count: object.amount }) : object.level ? t('level', { level: object.level }) : t('not_built');

    return button('object', `<span class="lab"><b>${amount}</b><span>${object.name}</span>${order?.end ? timeLeft(order.end) : upgradable ? icon('chevrons-up') : ''}</span>`, {
        value: machineName,
        style: `spot ${exists ? '' : 'vac'} ${order ? 'busy' : ''}`,
        css: box(position),
        'aria-label': `${object.name}, ${status}${upgradable ? `, ${t('can_upgrade')}` : ''}`,
    });
}

const requirementText = (object) => object.requires.filter(({ level, current }) => current < level)
    .map(({ name, level }) => `${name} ${level}`).join(', ');

/** The order button of a building or research, or what it is waiting for. */
function nextStep([machineName, object]) {
    const order = orderFor(machineName);
    const missing = shortage(object.price, object);

    if (order) return order.end ? `<b class="run">${timeLeft(order.end)}</b>` : `<small>${t('queued')}</small>`;
    if (!object.ready) return `<small class="no" title="${t('requires', { list: requirementText(object) })}">${t('requires', { list: requirementText(object) })}</small>`;
    if (object.blocked) return '<small>–</small>';
    if (missing) {
        return `<small>${missing.reason === 'electricity' ? t('needs_electricity', { amount: short(missing.amount) })
            : Number.isFinite(missing.wait) ? t('in_time', { time: duration(missing.wait) }) : t('locked')}</small>`;
    }

    return button(object.kind === 'research' ? 'study' : 'build', `${icon('chevrons-up')}${object.target}`, {
        value: machineName, style: 'go', 'aria-label': `${object.name}, ${t('upgrade_to', { level: object.target })}`,
    });
}

/** Object of a grid: its picture and number, and below them the next step. */
function tile([machineName, object]) {
    const isUnit = object.kind === 'unit';
    const order = orderFor(machineName);
    const exists = (isUnit ? object.amount : object.level) > 0;
    const step = !isUnit ? nextStep([machineName, object])
        : !object.ready ? nextStep([machineName, object])
            : `<small>${object.blocked ? '–' : order ? t('in_progress') : t('up_to', { count: short(affordable(object)) })}</small>`;

    return `<div class="tile ${object.ready || exists ? '' : 'lock'} ${exists ? '' : 'none'} ${order ? 'busy' : ''}">
        ${button('object', `<img src="${objectImage(machineName)}" alt="" loading="lazy"><b class="q">${number(isUnit ? object.amount : object.level)}</b><span>${object.name}</span>`, { value: machineName })}
        <div class="nx">${step}</div></div>`;
}

const tiles = (group) => `<div class="grid">${objectsIn(group).map(tile).join('')}</div>`;

const cost = (object) => object.price
    .map((price, index) => (price > 0 ? `<span class="${index < 3 && stock(index) < price ? 'no' : ''}"><img src="${picture([...RESOURCES, 'electricity'][index])}" alt="">${short(price)}</span>` : ''))
    .join('');

/** Row of the command panel, with level, cost and order in sight. */
function panelRow([machineName, object]) {
    const isUnit = object.kind === 'unit';
    const amount = isUnit ? object.amount : object.level;
    const end = isUnit
        ? (object.ready && !object.blocked && affordable(object) ? button('object', icon('plus'), { value: machineName, style: 'go', 'aria-label': `${t('build')}: ${object.name}` }) : '')
        : nextStep([machineName, object]);

    return `<div class="line ${amount ? '' : 'none'} ${orderFor(machineName) ? 'busy' : ''}">
        ${button('object', `<img src="${objectImage(machineName)}" alt=""><b class="q">${short(amount)}</b><span class="tx"><b>${object.name}</b><span class="rs">${cost(object)}</span></span>`, { value: machineName, style: 'g' })}
        <div class="end">${end}</div></div>`;
}

const zoneTabs = (name) => `<div class="seg">${ZONES.map((key) => link(urls[key], t(key), {
    style: 'plate', 'data-screen': key, 'aria-current': key === name ? 'page' : null,
})).join('')}</div>`;

function zone(name) {
    const { scenes, base } = store.state;
    const scene = scenes[name];

    if (!scene) {
        return `<div class="room moon"><div class="hero low" style="--im:url(${base.image})"><div><h1>${escape(base.name)}</h1><p>${base.coordinates}</p></div></div>${tiles(name)}</div>
            <div class="over">${zoneTabs(name)}</div>`;
    }

    // Wide screens have room for the panel next to the scene, the others show one or the other.
    if (WIDE.matches && view.panel) {
        return `<section class="panel" aria-label="${t('panel')}">
            <div class="cap">${zoneTabs(name)}${button('toggle-list', icon('chevron-left'), { style: 'plate sq', 'aria-label': t('hide_panel'), title: t('hide_panel') })}</div>
            <div class="lines">${objectsIn(name).map(panelRow).join('')}</div></section>${painting(name, scene)}`;
    }

    const asList = !WIDE.matches && view.list;
    const toggle = WIDE.matches
        ? button('toggle-list', `${icon('list')}<span>${t('panel')}</span>`, { style: 'plate', 'aria-label': t('show_panel') })
        : button('toggle-list', `${icon(view.list ? 'photo' : 'list')}<span>${t(view.list ? 'scene' : 'list')}</span>`, {
            style: 'plate sq', 'aria-label': t(view.list ? 'show_scene' : 'show_list'),
        });

    return `${asList ? `<div class="room zone">${tiles(name)}</div>` : painting(name, scene)}<div class="over">${zoneTabs(name)}${toggle}</div>`;
}

function painting(name, scene) {
    const layers = scene.layers.map(({ object, image, box: [x, y, width, height] }) =>
        `<img src="${image}" data-object="${object}" alt="" style="${box([x, y, width, height])}">`).join('');
    const markers = Object.entries(scene.markers).map(([machineName, position]) => marker(machineName, position)).join('');

    // Objects without a place in the painting, such as missiles, are reached from a tray.
    const unplaced = objectsIn(name).filter(([machineName]) => !scene.markers[machineName])
        .map(([machineName, object]) => button('object', `<b>${number(object.amount ?? object.level)}</b> ${object.name}`, { value: machineName, style: 'plate' })).join('');

    return `<div class="pan" data-focus="${FOCUS[name]}"><div class="scene">
        <img src="${scene.background}" alt="" style="inset:0;width:100%;height:100%">${layers}${markers}
    </div></div>${unplaced ? `<div class="tray">${unplaced}</div>` : ''}`;
}

const hero = (image, title, subtitle, actions) =>
    `<div class="hero" style="--im:url(${picture(`headers/${image}`)})"><div><h1>${title}</h1><p>${subtitle}</p></div>${actions}</div>`;

/** Groups side by side on wide screens, as wide as the number of columns they get. */
const groups = (columns) => `<div class="groups" style="--groups:${Object.values(columns).map((count) => `minmax(0, ${count}fr)`).join(' ')}">
    ${Object.entries(columns).map(([group, count]) => `<section style="--columns:${count}"><h2>${t(group)}</h2>${tiles(group)}</section>`).join('')}</div>`;

const rooms = {
    arsenal() {
        const { base, objects } = store.state;
        const level = objects.shipyard?.level ?? 0;
        const subtitle = `${escape(base.name)}, ${level ? t('level', { level }).toLowerCase() : t('not_built').toLowerCase()}`;
        const upgrade = button('object', `${icon('chevrons-up')}${t('upgrade_arsenal')}`, { value: 'shipyard', style: 'plate' });

        return `<div class="room">${hero('shipyard', t('arsenal'), subtitle, upgrade)}
            ${groups({ warships: 3, support: 3, defenses: 4 })}</div>`;
    },
    research() {
        const { objects } = store.state;
        const upgrade = objects.research_lab
            ? button('object', `${icon('chevrons-up')}${t('upgrade_laboratory')}`, { value: 'research_lab', style: 'plate' }) : '';

        return `<div class="room">${hero('research', t('research'), t('shared_research', { level: objects.research_lab?.level ?? 0 }), upgrade)}
            ${groups({ combat: 3, fleet: 2, economy: 2, command: 1 })}</div>`;
    },
};

/** Draws the current screen. The place the player scrolled to survives updates of the same screen. */
export function drawBase() {
    const { screen, list, panel } = view;
    const key = [screen, list, panel, WIDE.matches, store.state.base.id].join();
    const scrollers = () => $$('.pan, .room, .lines', element());
    const positions = key === drawn ? scrollers().map((old) => [old.scrollLeft, old.scrollTop]) : [];

    element().innerHTML = rooms[screen] ? rooms[screen]() : zone(screen);
    fitScene();

    scrollers().forEach((current, index) => {
        if (positions[index]) {
            [current.scrollLeft, current.scrollTop] = positions[index];
        } else if (current.dataset.focus) {
            const scene = current.firstElementChild;
            current.scrollLeft = scene.offsetWidth * current.dataset.focus - current.clientWidth / 2;
            current.scrollTop = (scene.offsetHeight - current.clientHeight) * 0.75;
        }
    });
    drawn = key;
}

/** A scene always covers its window: it fills the larger side and is dragged along the other. */
export function fitScene() {
    $$('.scene', element()).forEach((scene) => {
        const { clientWidth, clientHeight } = scene.parentElement;
        const ratio = SCENE.width / SCENE.height;
        const height = Math.max(clientHeight, clientWidth / ratio);
        scene.style.height = `${height}px`;
        scene.style.width = `${height * ratio}px`;
    });
}

/** Lights up the building under the mouse. */
export function highlight(machineName) {
    $$('.scene > img[data-object]', element()).forEach((image) => {
        // The mine is part of the terrain, so it needs less light to stand out.
        const light = image.dataset.object === 'metal_mine' ? 1.12 : 1.3;
        image.style.filter = image.dataset.object === machineName ? `brightness(${light})` : '';
    });
}
