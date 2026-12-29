/** The screens of a base: its three painted zones, the Naval Arsenal and the research. */

import { duration, escape, number } from './format.js';
import { affordable, shortage, store, t, urls } from './store.js';
import { $, $$, button, icon, link, objectImage, picture, timeLeft } from './ui.js';

export const ZONES = ['industry', 'harbor', 'defenses'];
const SCENE = { width: 2000, height: 857 };

/** Part of the scene that is in the middle at first, from 0 (left) to 1 (right). */
const FOCUS = { industry: 0.58, harbor: 0.6, defenses: 0.6 };

export const view = { screen: 'industry', list: false };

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

/** Row of the list view, with the order one tap away. */
function buildingRow([machineName, object]) {
    const order = orderFor(machineName);
    const missing = shortage(object.price, object);
    const label = object.level ? t('level', { level: object.level }) : t('not_built');

    let end;
    if (order) {
        end = order.end ? `<b>${timeLeft(order.end)}</b>` : `<small>${t('queued')}</small>`;
    } else if (!object.ready || object.blocked) {
        end = `<small>${t('locked')}</small>`;
    } else if (missing) {
        end = `<small>${Number.isFinite(missing.wait) ? t('in_time', { time: duration(missing.wait) }) : '–'}</small>`;
    } else {
        end = button('build', `${icon('chevrons-up')}${object.target}`, { value: machineName, style: 'go', 'aria-label': `${object.name}, ${t('upgrade_to', { level: object.target })}` });
    }

    return `<div class="row">${button('object', `<img src="${objectImage(machineName)}" alt=""><span><b>${object.name}</b><small>${label}</small></span>`, { value: machineName, style: 'g' })}<div class="end">${end}</div></div>`;
}

const unitRow = ([machineName, object]) => `<div class="row">
    ${button('object', `<img src="${objectImage(machineName)}" alt=""><span><b>${object.name}</b><small>${object.ready ? t('up_to', { count: number(object.blocked ? 0 : affordable(object)) }) : t('locked')}</small></span>`, { value: machineName, style: 'g' })}
    <b class="end">${number(object.amount)}</b></div>`;

function zone(name) {
    const { scenes, base } = store.state;
    const scene = scenes[name];
    const asList = view.list || !scene;

    const tabs = ZONES.map((key) => link(urls[key], t(key), { style: 'plate', 'data-screen': key, 'aria-current': key === name ? 'page' : null })).join('');
    const toggle = scene ? button('toggle-list', `${icon(view.list ? 'photo' : 'list')}<span>${t(view.list ? 'scene' : 'list')}</span>`, {
        style: 'plate sq', 'aria-label': t(view.list ? 'show_scene' : 'show_list'),
    }) : '';
    const head = `<div class="over"><div class="seg">${tabs}</div>${toggle}</div>`;

    if (asList) {
        const rows = objectsIn(name).map(name === 'defenses' ? unitRow : buildingRow).join('');
        const banner = scene ? '' : `<div class="hero low" style="--im:url(${base.image})"><div><h1>${escape(base.name)}</h1><p>${base.coordinates}</p></div></div>`;

        return `<div class="room zone ${scene ? '' : 'moon'}">${banner}<div class="rows">${rows || `<p>${t('no_buildings')}</p>`}</div></div>${head}`;
    }

    const layers = scene.layers.map(({ object, image, box: [x, y, width, height] }) =>
        `<img src="${image}" data-object="${object}" alt="" style="${box([x, y, width, height])}">`).join('');
    const markers = Object.entries(scene.markers).map(([machineName, position]) => marker(machineName, position)).join('');

    // Objects without a place in the painting, such as missiles, are reached from a tray.
    const unplaced = objectsIn(name).filter(([machineName]) => !scene.markers[machineName])
        .map(([machineName, object]) => button('object', `<b>${number(object.amount ?? object.level)}</b> ${object.name}`, { value: machineName, style: 'plate' })).join('');

    return `<div class="pan" data-focus="${FOCUS[name]}"><div class="scene">
        <img src="${scene.background}" alt="" style="inset:0;width:100%;height:100%">${layers}${markers}
    </div></div>${head}${unplaced ? `<div class="tray">${unplaced}</div>` : ''}`;
}

const hero = (image, title, subtitle, actions) =>
    `<div class="hero" style="--im:url(${picture(`headers/${image}`)})"><div><h1>${title}</h1><p>${subtitle}</p></div>${actions}</div>`;

const leave = () => link(urls.harbor, `${icon('x')}${t('leave')}`, { style: 'plate', 'data-screen': 'harbor' });

const requirementText = (object) => object.requires.filter(({ level, current }) => current < level)
    .map(({ name, level }) => `${name} ${level}`).join(', ');

function card([machineName, object], amount, note, style) {
    return button('object', `<img src="${objectImage(machineName)}" alt="" loading="lazy"><span class="q">${amount}</span>
        <span class="tx"><b>${object.name}</b><small>${note}</small></span>`, { value: machineName, style: `card ${style}` });
}

function unitCard([machineName, object]) {
    const order = orderFor(machineName);
    const note = !object.ready ? t('requires', { list: requirementText(object) })
        : object.blocked ? t(`blocked.${object.blocked}`)
            : order ? t('in_progress') : t('up_to', { count: number(affordable(object)) });

    return card([machineName, object], number(object.amount), note, `${object.ready ? '' : 'lock'} ${order ? 'busy' : ''}`);
}

function researchCard([machineName, object]) {
    const order = orderFor(machineName);
    const missing = shortage(object.price, object);
    const note = order ? (order.end ? timeLeft(order.end) : t('queued'))
        : !object.ready ? t('requires', { list: requirementText(object) })
            : !missing ? t('ready_to_start')
                : Number.isFinite(missing.wait) ? t('in_time', { time: duration(missing.wait) })
                    : missing.reason === 'electricity' ? t('needs_electricity', { amount: number(missing.amount) }) : t('locked');

    return card([machineName, object], object.level, note, `${object.ready || order ? '' : 'lock'} ${order ? 'busy' : ''}`);
}

const cards = (title, group, draw) => `<h2>${t(title)}</h2><div class="cards">${objectsIn(group).map(draw).join('')}</div>`;

const rooms = {
    arsenal() {
        const { base, objects } = store.state;
        const level = objects.shipyard?.level ?? 0;
        const subtitle = `${escape(base.name)}, ${level ? t('level', { level }).toLowerCase() : t('not_built').toLowerCase()}`;
        const upgrade = button('object', `${icon('chevrons-up')}${t('upgrade_arsenal')}`, { value: 'shipyard', style: 'plate' });

        return `<div class="room">${hero('shipyard', t('arsenal'), subtitle, upgrade + leave())}
            ${cards('warships', 'warships', unitCard)}${cards('support', 'support', unitCard)}${cards('defenses', 'defenses', unitCard)}</div>`;
    },
    research() {
        const { objects } = store.state;
        const upgrade = objects.research_lab
            ? button('object', `${icon('chevrons-up')}${t('upgrade_laboratory')}`, { value: 'research_lab', style: 'plate' }) : '';

        return `<div class="room">${hero('research', t('research'), t('shared_research', { level: objects.research_lab?.level ?? 0 }), upgrade + leave())}
            ${['combat', 'fleet', 'economy', 'command'].map((group) => cards(group, group, researchCard)).join('')}</div>`;
    },
};

/** Draws the current screen. The place the player scrolled to survives updates of the same screen. */
export function drawBase() {
    const { screen, list } = view;
    const key = [screen, list, store.state.base.id].join();
    const old = $('.pan, .room', element());
    const position = key === drawn && old ? [old.scrollLeft, old.scrollTop] : null;

    element().innerHTML = rooms[screen] ? rooms[screen]() : zone(screen);
    fitScene();

    const current = $('.pan, .room', element());
    if (position) {
        [current.scrollLeft, current.scrollTop] = position;
    } else if (current.dataset.focus) {
        const scene = current.firstElementChild;
        current.scrollLeft = scene.offsetWidth * current.dataset.focus - current.clientWidth / 2;
        current.scrollTop = (scene.offsetHeight - current.clientHeight) * 0.75;
    }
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
