/** The Allied Supply Depot: Fuel for the allied fleets that defend the base. */

import { clock, escape, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { stock, store, t, urls } from './store.js';
import { $, button, icon, line, objectImage, picture, timeLeft, toast } from './ui.js';

const FUEL = 2;
const HOURS = [1, 2, 4, 8, 16, 32];

const depot = () => store.state.depot;

let open = null;
let hours = 1;

const current = () => depot().fleets.find(({ id }) => id === open) ?? depot().fleets[0];
const price = ({ fuelInTenHours }, time) => Math.ceil((fuelInTenHours * time) / 10);

const row = (fleet) => {
    const { id, commander, from, place, leaves, ships } = fleet;

    return button('fleet', `<span class="tx"><b>${escape(commander)}</b><small>${from ? `${t('depot_from', { place: from })}, ` : ''}${t('depot_at', { place: escape(place) })}</small></span>
        <b>${icon('ship')} ${timeLeft(leaves)}</b>
        <span class="crew">${ships.map(({ object, name, amount }) => `<span><img src="${objectImage(object)}" alt="${name}">${short(amount)}</span>`).join('')}</span>`, {
        value: id, style: 'seller', 'aria-pressed': fleet === current() ? 'true' : 'false', 'data-key': `fleet-${id}`,
    });
};

function form(fleet) {
    const options = HOURS.filter((value) => value <= depot().maxHours);

    return `<div><h2>${escape(fleet.commander)}</h2>${fleet.ships.map(({ object, name, amount }) => line(name, number(amount), { image: objectImage(object) })).join('')}
            ${line(t('leaves_in'), timeLeft(fleet.leaves), { image: picture('time') })}</div>
        <div><h2>${t('depot_more')}</h2><div class="hours">${options.map((value) => button('hours', t('depot_hours', { count: value }), {
        value, style: 'plate', disabled: !fleet.canExtend, 'aria-pressed': hours === value ? 'true' : 'false',
    })).join('')}</div>
            ${line(t('depot_per_hour'), number(fleet.fuelInTenHours / 10), { image: picture('fuel') })}
            ${line(t('depot_until'), clock(fleet.leaves + hours * 3600), { image: picture('time') })}</div>`;
}

function signature(fleet) {
    const cost = price(fleet, hours);
    const missing = Math.ceil(cost - stock(FUEL));
    const problem = !fleet.canExtend ? t('depot_cannot') : missing > 0 ? t('missing_fuel', { amount: number(missing) }) : null;

    return `<p class="${problem ? '' : 'ok'}">${problem ?? t('depot_summary', { amount: number(cost), count: hours })}</p>
        ${button('supply', `${icon('send')}${t('depot_send')}`, { value: fleet.id, style: 'go', disabled: Boolean(problem) })}`;
}

function markup() {
    if (!depot()?.fleets.length) return `<div class="desk ranks"><div class="lines"><p class="nothing">${t(depot() ? 'depot_empty' : 'depot_none')}</p></div></div>`;

    const fleet = current();

    return `<div class="fleet trade depot"><div class="bar" style="--im:url(${picture('headers/alliance')})"><h1>${t('depot')}</h1><p>${t('depot_use')}</p></div>
        <div class="yard"><div class="sellers">${depot().fleets.map(row).join('')}</div></div>
        <section class="paper" aria-label="${t('order')}"><div class="doc" data-key="fleet-${fleet.id}">${form(fleet)}</div><div class="sign">${signature(fleet)}</div></section></div>`;
}

let drawn = null;

export function draw() {
    const root = $('#sc-base');
    const key = [store.state.base.id, Boolean(depot()?.fleets.length)].join();

    if (drawn === key) patch(root, markup());
    else drawScreen(root, key, markup());
    drawn = key;
}

export const actions = {
    fleet(id) {
        open = Number(id);
        draw();
    },

    hours(value) {
        hours = Number(value);
        draw();
    },

    supply: (id) => send(urls.supply, { fleet_mission_id: id, extension_hours: hours }, () => {
        draw();
        toast(t('depot_sent'));
    }),
};
