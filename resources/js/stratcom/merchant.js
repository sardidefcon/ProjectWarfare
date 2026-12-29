/** The merchants: one exchanges resources, the other buys ships and defenses for scrap. */

import { closeDossier, openDossier, register } from './dossiers.js';
import { number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, heading, icon, line, objectImage, picture, toast } from './ui.js';

/** Either 'exchange' or 'scrap'. */
let screen = $('#sc-base')?.dataset.screen;

const merchant = () => store.state.merchant;
const offers = () => merchant().offers;
const here = () => offers().findIndex((offer) => offer.here);

/** The resource to sell, and how much to get of each one for it. */
let selling = Math.max(0, store.state.merchant ? here() : 0);
let wanted = [0, 0, 0];

/** Units to scrap, by id. */
let scrapping = {};

/** Free storage of this base. */
const room = (index) => Math.max(0, Math.floor(store.state.resources.storage[index] - stock(index)));

const influence = (amount) => `<img src="${picture('influence')}" alt="${t('influence')}">${number(amount)}`;
const canPay = (amount) => store.state.player.influence >= amount;

/* ---------- exchange ---------- */

const rate = (index) => offers()[selling].rates[index]?.[0] ?? 0;
const priceOf = (index) => (wanted[index] ? Math.ceil(wanted[index] / rate(index)) : 0);
const totalPrice = () => wanted.reduce((sum, _, index) => sum + priceOf(index), 0);

/** The most that can be received of a resource, next to what is already chosen of the other one. */
function mostOf(index) {
    const left = Math.floor(stock(selling)) - totalPrice() + priceOf(index);

    return Math.max(0, Math.min(room(index), Math.floor(left * rate(index))));
}

function trimTrade() {
    if (!offers()[selling].here) wanted = [0, 0, 0];
    wanted = wanted.map((amount, index) => (index === selling ? 0 : Math.min(amount, mostOf(index))));
}

/** What 1,000 of a resource are worth. Until the merchant is here, only the limits are known. */
const worth = ([worst, best]) => (worst === best ? number(worst * 1000) : `${number(worst * 1000)}–${number(best * 1000)}`);

function seller(offer, index) {
    const amount = stock(index);
    const others = offer.rates.map((values, other) => (values ? `<span><img src="${picture(RESOURCES[other])}" alt="${t(RESOURCES[other])}">${worth(values)}</span>` : '')).join('');

    return button('sell', `<img src="${picture(RESOURCES[index])}" alt=""><span class="tx"><b>${t(RESOURCES[index])}</b>
            <small>${t('stored_of', { amount: short(amount), total: short(store.state.resources.storage[index]) })}</small></span>
        <span class="deal"><small>${t('for_thousand')}</small><span class="rs">${others}</span></span>
        ${offer.here ? `<em>${t('merchant_here')}</em>` : ''}`, {
        value: index, style: `seller ${offer.here ? 'here' : ''}`, 'aria-pressed': index === selling ? 'true' : 'false', 'data-key': `sell-${index}`,
    });
}

function tradeForm() {
    const rows = RESOURCES.map((name, index) => {
        if (index === selling) return '';
        const most = mostOf(index);

        return `<div class="want"><div class="ln"><img src="${picture(name)}" alt=""><span>${t(name)}<small>${t('room_for', { amount: short(room(index)) })}</small></span>
            <input type="number" inputmode="numeric" min="0" max="${most}" placeholder="0" value="${wanted[index] || ''}" data-plan="want:${index}" aria-label="${t(name)}">
            ${button('most', t('most'), { value: index, style: 'plate' })}</div>
            <input type="range" min="0" max="${most}" value="${wanted[index]}" data-plan="want:${index}" aria-label="${t(name)}" ${most ? '' : 'disabled'}></div>`;
    }).join('');

    return `<div><h2>${t('you_get')}</h2><div class="load">${rows}</div></div>
        <div><h2>${t('you_give')}</h2>${line(t(RESOURCES[selling]), number(totalPrice()), { image: picture(RESOURCES[selling]) })}
            ${line(t('left_over'), number(stock(selling) - totalPrice()))}
            <p class="t">${t('trade_once')}</p>
            <div class="stacked">${button('call', `${t('new_rates')} ${influence(merchant().cost)}`, { value: selling, style: 'plate', disabled: !canPay(merchant().cost) })}
            ${button('dossier', t('send_away'), { value: 'send-away', style: 'plate' })}</div></div>`;
}

function callForm() {
    const other = here();
    const { rates } = offers()[selling];

    return `<div><h2>${t('merchant_for', { resource: t(RESOURCES[selling]) })}</h2><p class="t">${t('merchant_use')}</p>
            ${other < 0 ? '' : `<p class="t warn">${t('merchant_replaces', { resource: t(RESOURCES[other]) })}</p>`}</div>
        <div><h2>${t('for_thousand_of', { resource: t(RESOURCES[selling]) })}</h2>
            ${rates.map((values, index) => (values ? line(t(RESOURCES[index]), worth(values), { image: picture(RESOURCES[index]) }) : '')).join('')}</div>`;
}

function tradeSignature() {
    if (!offers()[selling].here) {
        const { cost } = merchant();

        return `<p class="${canPay(cost) ? 'ok' : ''}">${canPay(cost) ? t('pay_for_call') : t('missing_influence', { amount: number(cost - store.state.player.influence) })}</p>
            ${button('call', `${t('call_merchant')} ${influence(cost)}`, { value: selling, style: 'go', disabled: !canPay(cost) })}`;
    }

    const price = totalPrice();
    const isFull = RESOURCES.every((_, index) => index === selling || !room(index));

    return `<p class="${isFull ? '' : 'ok'}">${isFull ? t('all_full') : price ? t('trade_summary', { amount: number(price), resource: t(RESOURCES[selling]) }) : t('choose_amounts')}</p>
        ${button('trade', t('trade'), { style: 'go', disabled: !price })}`;
}

/* ---------- scrap ---------- */

const units = () => merchant().scrap.units;
const unitOf = (id) => units().find((unit) => unit.id === Number(id));
const chosen = () => units().filter(({ id }) => scrapping[id] > 0);
const count = () => chosen().reduce((sum, { id }) => sum + scrapping[id], 0);

/** Resources for one unit. The server counts in whole resources when it looks for room. */
const paidFor = ({ price }) => price.map((amount) => Math.floor((amount * merchant().scrap.percentage) / 100));

const paidWithout = (skipped = null) => RESOURCES.map((_, index) => chosen()
    .reduce((sum, unit) => (unit.id === skipped ? sum : sum + paidFor(unit)[index] * scrapping[unit.id]), 0));

const paid = () => RESOURCES.map((_, index) => Math.floor(chosen()
    .reduce((sum, { id, price }) => sum + price[index] * scrapping[id], 0) * (merchant().scrap.percentage / 100)));

/** How many units of a kind fit in the storage, together with the others. */
function mostScrap(unit) {
    const taken = paidWithout(unit.id);
    const limits = paidFor(unit).map((amount, index) => (amount ? Math.floor((room(index) - taken[index]) / amount) : Infinity));

    return Math.max(0, Math.min(unit.amount, ...limits));
}

function chooseScrap(unit, amount) {
    scrapping[unit.id] = Math.min(amount, mostScrap(unit));

    return scrapping[unit.id];
}

function tile(unit) {
    const { id, object, name, amount } = unit;
    const selected = scrapping[id] ?? 0;

    return `<div class="tile ship ${amount ? '' : 'none lock'} ${selected ? 'on' : ''}" data-key="unit-${id}">
        ${button('unit', `<img src="${objectImage(object)}" alt="" loading="lazy"><b class="q">${short(amount)}</b><span>${name}</span>`, {
        value: id, disabled: !amount, 'aria-pressed': selected ? 'true' : 'false', 'aria-label': `${name}, ${t('in_port', { count: number(amount) })}`,
    })}
        <div class="nx"><input type="number" inputmode="numeric" min="0" max="${amount}" placeholder="0" value="${selected || ''}" data-plan="scrap:${id}" ${amount ? '' : 'disabled'} aria-label="${t('how_many', { name })}"></div></div>`;
}

function scrapYard() {
    const pick = (value, label) => button('pick', label, { value, style: 'plate' });
    const groups = ['warships', 'support', 'defenses'].map((group) => [group, units().filter((unit) => unit.group === group)]);

    return `<div class="tools">${pick('warships', t('warships'))}${pick('support', t('support'))}${pick('defenses', t('defenses'))}${pick('none', t('none'))}</div>
        ${groups.map(([group, list]) => {
        const has = list.some(({ amount }) => amount);

        return `<h2>${t(group)}</h2>${has ? '' : `<p class="nothing small">${t('nothing_here')}</p>`}<div class="grid ${has ? '' : 'empty'}">${list.map(tile).join('')}</div>`;
    }).join('')}`;
}

function scrapForm() {
    const { percentage, start, max, bargainCost } = merchant().scrap;
    const isBest = percentage >= max;
    const amounts = paid();

    return `<div><h2>${t('scrap_offer')}</h2><p class="offer"><b>${percentage}%</b><span>${t('scrap_offer_use')}</span></p>
            <div class="meter" style="--p:${((percentage - start) / (max - start)) * 100}%"></div>
            <p class="t">${t(isBest ? 'best_offer' : 'bargain_use', { max })}</p>
            ${isBest ? '' : `<div class="stacked">${button('bargain', `${t('bargain')} ${influence(bargainCost)}`, { style: 'plate', disabled: !canPay(bargainCost) })}</div>`}</div>
        <div><h2>${t('you_get')}</h2>${RESOURCES.map((name, index) => `<div class="ln tall"><img src="${picture(name)}" alt=""><span>${t(name)}<small>${t('room_for', { amount: short(room(index)) })}</small></span><b>${number(amounts[index])}</b></div>`).join('')}</div>`;
}

function scrapSignature() {
    const amount = count();
    const hasUnits = units().some((unit) => unit.amount);

    return `<p class="${amount || hasUnits ? 'ok' : ''}">${amount ? t('scrap_summary', { count: number(amount) }) : t(hasUnits ? 'choose_scrap' : 'nothing_to_scrap')}</p>
        ${button('dossier', t('scrap_them'), { value: 'scrap', style: 'go red', disabled: !amount })}`;
}

/* ---------- screen ---------- */

function markup() {
    const tab = (name, label) => button('screen', label, { value: name, style: 'plate', 'aria-pressed': screen === name ? 'true' : 'false' });
    const isScrap = screen === 'scrap';

    return `<div class="fleet trade ${screen}"><div class="bar" style="--im:url(${picture(isScrap ? 'headers/shipyard' : 'headers/merchant')})">
            <div class="seg">${tab('exchange', t('exchange'))}${tab('scrap', t('scrap_dealer'))}</div><p>${t(isScrap ? 'scrap_use' : 'exchange_use')}</p></div>
        <div class="yard">${isScrap ? scrapYard() : `<div class="sellers"><h2>${t('what_to_sell')}</h2>${offers().map(seller).join('')}</div>`}</div>
        <section class="paper" aria-label="${t('order')}"><div class="doc">${isScrap ? scrapForm() : offers()[selling].here ? tradeForm() : callForm()}</div>
            <div class="sign">${isScrap ? scrapSignature() : tradeSignature()}</div></section></div>`;
}

let drawn = null;

export function draw() {
    const root = $('#sc-base');
    const key = [screen, store.state.base.id].join();

    if (drawn === key) patch(root, markup());
    else drawScreen(root, key, markup());
    drawn = key;
}

/* ---------- what the player does ---------- */

export const actions = {
    screen(name) {
        screen = name;
        closeDossier();
        history.replaceState(null, '', name === 'scrap' ? urls.scrap : urls.merchant);
        draw();
    },

    sell(index) {
        selling = Number(index);
        wanted = [0, 0, 0];
        draw();
    },

    call: (index) => send(urls.callMerchant, { type: offers()[index].resource }, () => {
        wanted = [0, 0, 0];
        draw();
        toast(t('merchant_arrived'));
    }),

    most(index) {
        wanted[index] = mostOf(Number(index));
        draw();
    },

    trade() {
        const data = { give_resource: offers()[selling].resource, give_amount: totalPrice() };
        wanted.forEach((amount, index) => {
            if (amount) data[`receive_resources[${offers()[index].resource}]`] = amount;
        });
        send(urls.trade, data, () => {
            wanted = [0, 0, 0];
            draw();
            toast(t('trade_done'));
        });
    },

    'send-away': () => send(urls.dismissMerchant, {}, () => {
        closeDossier();
        toast(t('merchant_left'));
    }),

    unit(id) {
        const unit = unitOf(id);
        if (scrapping[id]) scrapping[id] = 0;
        else if (!chooseScrap(unit, unit.amount)) toast(t('no_room'));
        draw();
    },

    pick(group) {
        if (group === 'none') {
            scrapping = {};
        } else {
            const isShort = units().filter((unit) => unit.group === group).map((unit) => chooseScrap(unit, unit.amount) < unit.amount).some(Boolean);
            if (isShort) toast(t('no_room_for_all'));
        }
        draw();
    },

    bargain: () => send(urls.bargain, {}, ({ newPercentage }) => {
        trimScrap();
        draw();
        toast(t('new_offer', { percent: newPercentage }));
    }),

    'sell-scrap'() {
        const items = Object.fromEntries(chosen().map(({ id }) => [`items[${id}]`, scrapping[id]]));
        send(urls.sellScrap, { ...items, confirmed: 1 }, () => {
            scrapping = {};
            closeDossier();
            draw();
            toast(t('scrapped'));
        });
    },
};

/** Reacts to the fields while the player types. */
export function onInput(input, isFinal) {
    const [name, key] = input.dataset.plan.split(':');
    const value = Math.max(0, Math.floor(Number(input.value) || 0));

    if (name === 'want') wanted[key] = Math.min(value, mostOf(Number(key)));
    else chooseScrap(unitOf(key), value);
    draw();

    if (isFinal && input.type === 'number') input.value = (name === 'want' ? wanted : scrapping)[key] || '';
}

function trimScrap() {
    chosen().forEach((unit) => chooseScrap(unit, scrapping[unit.id]));
}

register({
    'send-away': () => ({
        body: `${heading(t('send_away'))}<p class="t">${t('send_away_question')}</p>`,
        foot: `${button('send-away', t('send_away'), { style: 'go red' })}${button('close', t('back'), { style: 'plate' })}`,
    }),

    scrap() {
        if (!count()) return null;
        const amounts = paid();

        return {
            body: `${heading(t('scrap_question', { count: number(count()) }), t('scrap_final'))}
                <h2>${t('scrap_these')}</h2>${chosen().map(({ id, object, name }) => line(name, number(scrapping[id]), { image: objectImage(object) })).join('')}
                <h2>${t('you_get')}</h2>${RESOURCES.map((name, index) => line(t(name), number(amounts[index]), { image: picture(name) })).join('')}`,
            foot: `${button('sell-scrap', `${icon('trash')}${t('scrap_them')}`, { style: 'go red' })}${button('close', t('back'), { style: 'plate' })}`,
        };
    },
});

let baseId = store.state.base.id;

/** New state arrived: there may be less room or fewer units than before. */
export function update() {
    if (store.state.base.id !== baseId) {
        baseId = store.state.base.id;
        scrapping = {};
        wanted = [0, 0, 0];
    }
    trimTrade();
    trimScrap();
}
