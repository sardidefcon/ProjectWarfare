/** What every plant of the base produces, how hard it works and what it all adds up to. */

import { countdown, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, line, objectImage, picture, toast } from './ui.js';

const FIGURES = [...RESOURCES, 'electricity'];
const HOURS = { hour: 1, day: 24, week: 168 };

const production = () => store.state.production;

/** Outputs that the player is setting right now, by plant. */
let moving = {};

const signed = (amount) => `${amount > 0 ? '+' : amount < 0 ? '−' : ''}${short(Math.abs(amount))}`;

const figure = (amount, index) => (amount ? `<span class="${amount < 0 ? 'used' : ''}"><img src="${picture(FIGURES[index])}" alt="${t(FIGURES[index])}">${signed(amount)}</span>` : '');

function plant({ object, id, name, level, isUnit, useful, amounts, percentage, max }) {
    const output = moving[id] ?? percentage;
    const size = !level ? t('not_built') : useful !== undefined ? t('units_useful', { count: number(level), max: number(useful) }) : isUnit ? t('units_there', { count: number(level) }) : t('level', { level });

    return `<div class="plant ${level ? '' : 'none'}" data-key="plant-${id}"><img src="${objectImage(object)}" alt="" loading="lazy">
        <span class="tx"><b>${name}</b><small>${size}</small></span>
        <span class="figs-row">${amounts.map(figure).join('')}</span>
        ${level ? `<label class="output"><input type="range" min="0" max="${max}" step="10" value="${output}" data-plan="${id}" aria-label="${t('output', { name })}"><b>${output}%</b></label>` : ''}</div>`;
}

function totals() {
    const { perHour } = store.state.resources;

    return `<div class="sums"><span></span>${Object.keys(HOURS).map((name) => `<b>${t(name)}</b>`).join('')}
        ${RESOURCES.map((name, index) => `<span><img src="${picture(name)}" alt="">${t(name)}</span>${Object.values(HOURS).map((hours) => `<b>${short(perHour[index] * hours)}</b>`).join('')}`).join('')}</div>`;
}

function storage() {
    const { perHour, storage: rooms } = store.state.resources;

    return RESOURCES.map((name, index) => {
        const amount = stock(index);
        const left = rooms[index] - amount;
        const text = left <= 0 ? t('is_full') : perHour[index] > 0 ? t('fills_in', { time: countdown((left / perHour[index]) * 3600) }) : t('stays_free');

        return `<div class="ln tall ${left <= 0 ? 'full' : ''}"><img src="${picture(name)}" alt=""><span>${t(name)}<small>${t('stored_of', { amount: short(amount), total: short(rooms[index]) })}</small></span><b>${text}</b></div>`;
    }).join('');
}

const extras = () => [{ key: null, amounts: production().basic }, ...production().bonuses]
    .filter(({ amounts }) => amounts.some(Boolean))
    .map(({ key, amounts }) => `<div class="ln"><span>${key ? t(`production_bonuses.${key}`) : t('basic_income')}</span><span class="figs-row">${amounts.map(figure).join('')}</span></div>`)
    .join('');

function markup() {
    const { plants, factor } = production();
    const { energy } = store.state.resources;
    const works = plants.filter(({ level }) => level);
    const canRaise = works.some(({ percentage }) => percentage < 100);

    return `<div class="fleet trade production"><div class="bar" style="--im:url(${picture('headers/market')})">
            <h1>${t('production')}</h1><p>${t('production_use')}</p>
            ${canRaise ? button('full-power', t('full_power'), { style: 'plate' }) : ''}</div>
        <div class="yard">${plants.map(plant).join('')}</div>
        <section class="paper" aria-label="${t('totals')}"><div class="doc">
            <div><h2>${t('totals')}</h2>${totals()}
                <h2>${t('electricity')}</h2>${line(t('energy_balance', { produced: number(energy.produced), used: number(energy.produced - energy.free) }), signed(energy.free), { image: picture('electricity') })}
                <p class="t ${factor < 100 ? 'warn' : ''}">${factor < 100 ? t('plants_slowed', { percent: Math.floor(factor) }) : t('plants_full_power')}</p></div>
            <div><h2>${t('storage')}</h2>${storage()}<h2>${t('comes_from')}</h2>${extras()}</div></div></section></div>`;
}

let drawn = null;

export function draw() {
    const root = $('#sc-base');

    if (store.state.base.outpost) {
        root.innerHTML = `<div class="desk ranks"><div class="lines"><p class="nothing">${t('production_outpost')}</p></div></div>`;
        drawn = null;
        return;
    }
    if (drawn === store.state.base.id) patch(root, markup());
    else drawScreen(root, store.state.base.id, markup());
    drawn = store.state.base.id;
}

export const actions = {
    /** Raises the plants one after the other, as the server takes them one at a time. */
    async 'full-power'() {
        for (const { id, level, percentage } of production().plants) {
            if (level && percentage < 100) await send(urls.setOutput, { id, percentage: 100 });
        }
        if (production().plants.every(({ level, percentage }) => !level || percentage === 100)) toast(t('saved'));
    },
};

export function onInput(input, isFinal) {
    const id = input.dataset.plan;
    moving[id] = Number(input.value);
    if (!isFinal) {
        input.nextElementSibling.textContent = `${input.value}%`;
        return;
    }

    send(urls.setOutput, { id, percentage: moving[id] }, () => {
        delete moving[id];
        draw();
    }).finally(() => { moving = {}; });
}
