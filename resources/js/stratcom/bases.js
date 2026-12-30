/** All bases side by side: every figure in its row, every base in its column. */

import { escape, number, short } from './format.js';
import { drawScreen, patch } from './scene.js';
import { RESOURCES, store, t, urls } from './store.js';
import { $, button, icon, link, objectImage, picture, timeLeft } from './ui.js';

const PARTS = ['resources', 'industry', 'harbor', 'defenses', 'fleet'];
const PART_KEY = 'stratcom.bases-part';

let part = PARTS.includes(localStorage.getItem(PART_KEY)) ? localStorage.getItem(PART_KEY) : 'resources';

const table = () => store.state.table;
const total = (values) => values.reduce((sum, value) => sum + value, 0);
const none = '<span class="none">–</span>';

/** Leads to the object at its base. */
const objectLink = (base, object, content, style, label) => link(`${urls.industry}?cp=${base.id}&open=${object}`, content, { style, 'aria-label': `${label}, ${escape(base.name)}` });

const title = (image, name) => `<th scope="row"><img src="${image}" alt=""><span>${name}</span></th>`;
const line = (image, name, cells, sum = '') => `<tr>${title(image, name)}${cells.map((cell, index) => `<td class="${table().bases[index].current ? 'cur' : ''}">${cell}</td>`).join('')}<td class="sum">${sum}</td></tr>`;

/* ---------- what is in each part ---------- */

/** What was in storage when the state arrived. The bar on top has the running figures of the current base. */
function resourceRows() {
    const { bases } = table();
    const stores = RESOURCES.map((name, index) => {
        const of = (key) => bases.map(({ resources }) => resources[key][index]);
        const storage = of('storage');
        const perHour = of('perHour');

        return line(picture(name), t(name), of('stock').map((amount, base) => {
            const isFull = amount >= storage[base];

            return `<b class="${isFull ? 'no' : ''}">${short(amount)}</b><small>${t('per_hour', { amount: short(perHour[base]) })}</small>
                <i class="${isFull ? 'full' : ''}" style="--p:${Math.min(100, (amount / Math.max(1, storage[base])) * 100)}%"></i>`;
        }), `<b>${short(total(of('stock')))}</b><small>${t('per_hour', { amount: short(total(perHour)) })}</small>`);
    });
    const order = (item, idle) => (item ? `<small class="busy">${item.amount ? `${number(item.amount)} × ` : ''}${item.name}${item.level ? ` ${item.level}` : ''}</small><b class="busy">${timeLeft(item.end)}</b>` : `<small>${idle}</small>`);

    return [
        ...stores,
        line(picture('electricity'), t('electricity'), bases.map(({ resources: { energy } }) =>
            `<b class="${energy.free < 0 ? 'no' : ''}">${short(energy.free)}</b><small>${t('energy_of', { used: short(energy.used), produced: short(energy.produced) })}</small>`)),
        line(picture('base'), t('plots_short'), bases.map(({ plots: { used, max } }) => `<b class="${used >= max ? 'no' : ''}">${used} / ${max}</b><i style="--p:${Math.min(100, (used / Math.max(1, max)) * 100)}%"></i>`),
            `<b>${total(bases.map(({ plots }) => plots.used))} / ${total(bases.map(({ plots }) => plots.max))}</b>`),
        line(objectImage('robot_factory'), t('under_construction'), bases.map(({ orders }) => order(orders.build, t('no_orders')))),
        line(objectImage('shipyard'), t('in_arsenal'), bases.map(({ orders }) => order(orders.units, t('no_orders')))),
    ];
}

const objectRows = () => (table().rows[part] ?? []).map(({ object, name }) => {
    const found = table().bases.map((base) => base.objects[object]);
    const isUnit = found.some((one) => one && 'amount' in one);

    const cells = found.map((one, index) => {
        const base = table().bases[index];
        if (!one) return none;
        if (isUnit) {
            const content = `<b>${short(one.amount)}</b>${one.coming ? `<small class="up">+${short(one.coming)}</small>` : ''}`;

            return objectLink(base, object, content, one.amount || one.coming ? '' : 'zero', `${name}: ${number(one.amount)}`);
        }

        const { level, target, can } = one;
        const content = `<b>${level}</b>${target === level ? '' : `<small class="busy">→ ${target}</small>`}${can ? icon('chevrons-up') : ''}`;

        return objectLink(base, object, content, level ? '' : 'zero', `${name}: ${level}${can ? `, ${t('can_order')}` : ''}`);
    });

    return line(objectImage(object), name, cells, isUnit ? `<b>${short(total(found.map((one) => one?.amount ?? 0)))}</b>` : '');
});

/* ---------- screen ---------- */

const heads = () => table().bases.map((base) => `<th scope="col" class="${base.current ? 'cur' : ''}">${link(`${urls.industry}?cp=${base.id}`, `<img src="${base.image}" alt="">
        <b>${escape(base.name)}</b><small>${base.coordinates}</small>`)}</th>`).join('');

function markup() {
    const tabs = PARTS.map((name) => button('part', t(`bases_parts.${name}`), { value: name, style: 'plate', 'aria-pressed': name === part ? 'true' : 'false' })).join('');
    const isObjects = part !== 'resources';
    const hasTotal = ['resources', 'defenses', 'fleet'].includes(part);

    const content = table()
        ? `<table class="${isObjects ? 'levels' : 'stocks'} ${hasTotal ? '' : 'no-sum'}"><thead><tr><td></td>${heads()}<th scope="col" class="sum">${t('total')}</th></tr></thead>
            <tbody>${(isObjects ? objectRows() : resourceRows()).join('')}</tbody></table>`
        : `<div class="closed"><img src="${picture('staff/commander')}" alt=""><div><p>${t('table_needs_chief')}</p>${link(`${urls.officers}?open=commander`, t('meet_chief'), { style: 'go' })}</div></div>`;

    return `<div class="desk compare"><div class="bar" style="--im:url(${picture('headers/overview-normal')})">${table() ? `<div class="seg">${tabs}</div>` : `<h1>${t('all_bases')}</h1>`}</div>
        <div class="lines">${content}</div></div>`;
}

let drawn = null;

export function draw() {
    if (drawn === part) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), part, markup());
    drawn = part;
}

export const actions = {
    part(name) {
        part = name;
        localStorage.setItem(PART_KEY, name);
        draw();
    },
};
