/** The Rapid Deployment Hub: ships that change outposts at once. */

import { duration, escape, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, store, t, urls } from './store.js';
import { $, button, icon, line, objectImage, picture, timeLeft, toast } from './ui.js';

const hub = () => store.state.hub;

/** How many ships of each kind leave, by id. */
let leaving = {};
let target = null;

const ready = (wait) => store.state.now + wait;
const isResting = (wait) => ready(wait) > now();
const baseOf = ({ id }) => store.state.bases.find((base) => base.id === id);
/** Outposts tend to have the same name, so they are told apart by the base they are next to. */
const placeOf = (option) => {
    const outpost = baseOf(option);

    return escape(store.state.bases.find((base) => !base.outpost && base.coordinates === outpost.coordinates)?.name ?? outpost.name);
};
const chosen = () => hub().ships.filter(({ id }) => leaving[id] > 0);
const count = () => chosen().reduce((sum, { id }) => sum + leaving[id], 0);

/** The hub that the player chose, or else the usual one, or the first that is ready. */
function destination() {
    const { targets, usual } = hub();
    const byId = (id) => targets.find((option) => option.id === id);

    return byId(target) ?? byId(usual) ?? targets.find(({ wait }) => !isResting(wait)) ?? targets[0] ?? null;
}

/* ---------- ships ---------- */

function tile({ id, object, name, amount }) {
    const selected = leaving[id] ?? 0;

    return `<div class="tile ship ${amount ? '' : 'none lock'} ${selected ? 'on' : ''}" data-key="ship-${id}">
        ${button('ship', `<img src="${objectImage(object)}" alt="" loading="lazy"><b class="q">${short(amount)}</b><span>${name}</span>`, {
        value: id, disabled: !amount, 'aria-pressed': selected ? 'true' : 'false', 'aria-label': `${name}, ${t('in_port', { count: number(amount) })}`,
    })}
        <div class="nx"><input type="number" inputmode="numeric" min="0" max="${amount}" placeholder="0" value="${selected || ''}" data-plan="${id}" ${amount ? '' : 'disabled'} aria-label="${t('how_many', { name })}"></div></div>`;
}

const ships = () => `<div class="tools">${['warships', 'support', 'all', 'none'].map((group) => button('pick', t(group), { value: group, style: 'plate' })).join('')}</div>
    ${['warships', 'support'].map((group) => `<h2>${t(group)}</h2><div class="grid">${hub().ships.filter((ship) => ship.group === group).map(tile).join('')}</div>`).join('')}`;

/* ---------- order ---------- */

function form() {
    const { targets, usual } = hub();
    const current = destination();
    if (!current) return `<div><h2>${t('destination')}</h2><p class="t">${t('hub_alone')}</p></div>`;

    const places = targets.map((option) => {
        const base = baseOf(option);
        const state = isResting(option.wait) ? t('hub_ready_in', { time: timeLeft(ready(option.wait)) }) : t('hub_ready');

        return button('to', `<img src="${base.image}" alt=""><span><b>${placeOf(option)}</b><small>${base.coordinates}, ${state}</small></span>`, {
            value: option.id, style: 'place', 'aria-pressed': option === current ? 'true' : 'false', 'data-key': `hub-${option.id}`,
        });
    }).join('');

    return `<div><h2>${t('hub_targets')}</h2><div class="places">${places}</div>
            ${current.id === usual ? `<p class="t">${icon('flag')} ${t('hub_usual')}</p>` : button('usual', `${icon('flag')}${t('hub_make_usual')}`, { value: current.id, style: 'plate' })}</div>
        <div><h2>${t('hub_ships')}</h2>${chosen().map(({ id, object, name }) => line(name, number(leaving[id]), { image: objectImage(object) })).join('') || `<p class="t">${t('hub_choose')}</p>`}
            ${line(t('hub_rest'), duration(current.rest), { image: picture('time') })}</div>`;
}

function obstacle(current) {
    if (!current) return t('hub_alone');
    if (isResting(hub().wait)) return `${t('hub_resting')} ${timeLeft(ready(hub().wait))}`;
    if (isResting(current.wait)) return t('hub_target_resting');

    return count() ? null : t('hub_choose');
}

function signature() {
    const current = destination();
    const problem = obstacle(current);

    return `<p class="${problem ? '' : 'ok'}">${problem ?? t('hub_summary', { count: number(count()), name: placeOf(current) })}</p>
        ${button('move', `${icon('send')}${t('hub_move', { count: number(count()) })}`, { style: 'go', disabled: Boolean(problem) })}`;
}

/* ---------- screen ---------- */

function markup() {
    if (!hub()) return `<div class="desk ranks"><div class="lines"><p class="nothing">${t('hub_none')}</p></div></div>`;

    return `<div class="fleet trade scrap hub"><div class="bar" style="--im:url(${picture('headers/movement')})"><h1>${t('hub')}</h1><p>${t('hub_use')}</p></div>
        <div class="yard">${ships()}</div>
        <section class="paper" aria-label="${t('order')}"><div class="doc">${form()}</div><div class="sign">${signature()}</div></section></div>`;
}

let drawn = null;

export function draw() {
    const root = $('#sc-base');
    const key = [store.state.base.id, Boolean(hub())].join();

    if (drawn === key) {
        patch(root, markup());
    } else {
        leaving = {};
        target = null;
        drawScreen(root, key, markup());
    }
    drawn = key;
}

/** Ships may have left with a fleet in the meantime. */
export function update() {
    hub()?.ships.forEach(({ id, amount }) => { leaving[id] = Math.min(leaving[id] ?? 0, amount); });
    draw();
}

export const actions = {
    ship(id) {
        const { amount } = hub().ships.find((ship) => ship.id === Number(id));
        leaving[id] = leaving[id] ? 0 : amount;
        draw();
    },

    pick(group) {
        if (group === 'none') leaving = {};
        else hub().ships.filter((ship) => group === 'all' || ship.group === group).forEach(({ id, amount }) => { leaving[id] = amount; });
        draw();
    },

    to(id) {
        target = Number(id);
        draw();
    },

    usual: (id) => send(urls.usualHub, { targetMoonId: id }, () => {
        draw();
        toast(t('saved'));
    }),

    move() {
        const data = Object.fromEntries(chosen().map(({ id }) => [`ship_${id}`, leaving[id]]));
        send(urls.moveShips, { targetMoonId: destination().id, ...data }, () => {
            leaving = {};
            draw();
            toast(t('hub_moved'));
        });
    },
};

export function onInput(input, isFinal) {
    const id = input.dataset.plan;
    leaving[id] = Math.min(Number(input.max), Math.max(0, Math.floor(Number(input.value) || 0)));
    draw();
    if (isFinal) input.value = leaving[id] || '';
}
