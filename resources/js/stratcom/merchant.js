/** The merchants: the exchange, the auction house, the importer and the dealer who buys ships and defenses for scrap. */

import { closeDossier, openDossier, register } from './dossiers.js';
import { escape, itemTime, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { RESOURCES, stock, store, t, urls } from './store.js';
import { $, button, heading, icon, line, link, objectImage, picture, timeLeft, toast } from './ui.js';

const SCREENS = ['exchange', 'auction', 'imports', 'scrap'];
const IMAGES = { exchange: 'merchant', auction: 'auction', imports: 'imports', scrap: 'shipyard' };

let screen = $('#sc-base')?.dataset.screen;

const merchant = () => store.state.merchant;
const offers = () => merchant().offers;
const here = () => offers().findIndex((offer) => offer.here);

/** The resource to sell, and how much to get of each one for it. */
let selling = Math.max(0, store.state.merchant ? here() : 0);
let wanted = [0, 0, 0];

/** What the player pays with at the auction or for the container. */
let payment = [0, 0, 0];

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
            <h2>${t('after_trade')}</h2>${RESOURCES.map((name, index) => {
        const amount = stock(index) + (index === selling ? -totalPrice() : wanted[index]);

        return `${line(t(name), t('stored_of', { amount: short(amount), total: short(store.state.resources.storage[index]) }), { image: picture(name) })}
                <div class="meter" style="--p:${Math.min(100, (amount / Math.max(1, store.state.resources.storage[index])) * 100)}%"></div>`;
    }).join('')}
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

/* ---------- payments with any mix of resources ---------- */

const valueOf = (index) => merchant().values[index];
const paidValue = () => Math.floor(payment.reduce((sum, amount, index) => sum + amount * valueOf(index), 0));

/** What the payment has to add up to on the current screen. */
const target = () => (screen === 'auction' ? merchant().auction.next - merchant().auction.mine : merchant().imports.price);

/** Pays all that the other resources leave to pay, as far as the storage goes. */
function fill(index) {
    const others = payment.reduce((sum, amount, other) => (other === index ? sum : sum + amount * valueOf(other)), 0);

    return Math.min(Math.floor(stock(index)), Math.max(0, Math.ceil((target() - others) / valueOf(index))));
}

function paymentForm() {
    const needed = target();
    const paying = paidValue();

    return `<div><h2>${t('pay_with')}</h2><div class="load">${RESOURCES.map((name, index) => {
        const most = Math.floor(stock(index));

        return `<div class="want"><div class="ln"><img src="${picture(name)}" alt=""><span>${t(name)}<small>${t('counts_for', { value: valueOf(index) })}</small></span>
            <input type="number" inputmode="numeric" min="0" max="${most}" placeholder="0" value="${payment[index] || ''}" data-plan="pay:${index}" aria-label="${t(name)}">
            ${button('fill', t('fill'), { value: index, style: 'plate', disabled: !fill(index) || fill(index) === payment[index] })}</div>
            <input type="range" min="0" max="${most}" value="${payment[index]}" data-plan="pay:${index}" aria-label="${t(name)}" ${most ? '' : 'disabled'}></div>`;
    }).join('')}</div>
        ${line(t('needed'), number(needed))}${line(t('you_pay'), number(paying), { style: paying >= needed ? 'up' : '' })}
        <div class="meter" style="--p:${Math.min(100, (paying / Math.max(1, needed)) * 100)}%"></div></div>`;
}

const itemPicture = ({ item, quality }) => picture(`items/${item}-${quality}`);
const itemName = ({ name, quality }) => `${name}, ${t(`qualities.${quality}`)}`;

/** An item on display, with what is known about it. */
const showcase = (image, item, rows, mark = '') => `<div class="lot ${item?.quality ?? ''}" style="--im:url(${image})">${mark}
        <div>${item ? `<img src="${itemPicture(item)}" alt="">` : ''}<div>${rows}</div></div></div>`;

/* ---------- auction ---------- */

function auctionHall() {
    const { auction } = merchant();
    const { last } = auction;
    const rule = (name, values) => `<li>${t(`auction_rule_${name}`, values)}</li>`;
    const state = auction.leading ? `<em class="good">${t('you_lead')}</em>` : auction.mine ? `<em class="bad">${t('you_are_behind')}</em>` : '';

    return `${showcase(picture('headers/auction'), auction, `<h1>${itemName(auction)}</h1><p>${auction.use} <b>−${itemTime(auction.minutes)}</b></p>`, state)}
        <div class="facts"><div><small>${t('ends_in')}</small><b>${timeLeft(auction.endsAt)}</b></div>
            <div><small>${t('highest_bid')}</small><b>${auction.highest ? number(auction.highest) : '–'}</b><small>${auction.leader ? escape(auction.leader) : t('no_bids')}</small></div>
            <div><small>${t('your_bid')}</small><b>${auction.mine ? number(auction.mine) : '–'}</b></div></div>
        <div class="notice"><h2>${t('auction_rules')}</h2><ul>${rule('step', { percent: auction.step })}${rule('sum')}${rule('refund', { percent: auction.refund })}${rule('overtime', { minutes: Math.round(auction.overtime / 60) })}</ul></div>
        ${last ? `<h2>${t('last_auction')}</h2><div class="past"><img src="${itemPicture(last)}" alt=""><span><b>${itemName(last)}</b><small>${last.winner ? escape(last.winner) : t('nobody_won')}</small></span></div>` : ''}`;
}

function auctionForm() {
    const { auction } = merchant();

    return `${auction.leading ? `<div><h2>${t('you_lead')}</h2><p class="t">${t('auction_rule_overtime', { minutes: Math.round(auction.overtime / 60) })}</p></div>` : paymentForm()}
        <div><h2>${itemName(auction)}</h2>${line(t('highest_bid'), auction.highest ? number(auction.highest) : '–')}${line(t('your_bid'), auction.mine ? number(auction.mine) : '–')}
            ${line(t('ends_in'), timeLeft(auction.endsAt), { image: picture('time') })}<p class="t">${t('auction_rule_sum')}</p></div>`;
}

function auctionSignature() {
    const { auction } = merchant();
    const missing = target() - paidValue();
    const note = auction.leading ? t('you_lead') : missing > 0 ? t('bid_left', { amount: number(missing) }) : t('bid_ready', { amount: number(auction.mine + paidValue()) });

    return `<p class="${auction.leading || missing <= 0 ? 'ok' : ''}">${note}</p>${button('bid', t('bid'), { style: 'go', disabled: auction.leading || missing > 0 || store.state.player.vacation })}`;
}

/* ---------- imports ---------- */

function importYard() {
    const { opened, price, nextAt, items } = merchant().imports;
    const rows = opened
        ? `<h1>${itemName(opened)}</h1><p>${opened.use} <b>−${itemTime(opened.minutes)}</b></p>`
        : `<h1>${t('container')}</h1>`;

    return `${showcase(picture('headers/imports'), opened, rows, opened ? `<em class="good">${t('container_was')}</em>` : '')}
        <div class="facts"><div><small>${t('container_price')}</small><b>${opened ? '–' : number(price)}</b></div>
            <div><small>${t('container_next')}</small><b>${timeLeft(nextAt)}</b></div></div>
        <h2>${t('container_any')}</h2><div class="goods inside"><div>${items.map(({ key, name }) => `<div class="tile"><img src="${picture(`items/${key}-gold`)}" alt=""><b>${name}</b></div>`).join('')}</div></div>`;
}

function importForm() {
    const { opened, nextAt, odds } = merchant().imports;
    if (!opened) {
        return `${paymentForm()}<div><h2>${t('container_inside')}</h2>${Object.entries(odds).map(([quality, chance]) => line(t(`qualities.${quality}`), `${chance}%`)).join('')}
            <p class="t">${t('container_any')}.</p></div>`;
    }

    return `<div><h2>${itemName(opened)}</h2><div class="photo"><img src="${itemPicture(opened)}" alt=""></div><p class="t">${opened.use} −${itemTime(opened.minutes)}</p></div>
        <div>${line(t('container_next'), timeLeft(nextAt), { image: picture('time') })}</div>`;
}

function importSignature() {
    if (merchant().imports.opened) return `<p class="ok">${t('to_inventory')}</p>${link(urls.shop, t('see_inventory'), { style: 'go' })}`;
    const missing = target() - paidValue();

    return `<p class="${missing > 0 ? '' : 'ok'}">${missing > 0 ? t('bid_left', { amount: number(missing) }) : t('container_ready')}</p>
        ${button('open-container', t('container_open'), { style: 'go', disabled: missing > 0 || store.state.player.vacation })}`;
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

const VIEWS = {
    exchange: {
        yard: () => `<div class="sellers"><h2>${t('what_to_sell')}</h2>${offers().map(seller).join('')}</div>`,
        paper: () => (offers()[selling].here ? tradeForm() : callForm()),
        signature: tradeSignature,
    },
    auction: { yard: auctionHall, paper: auctionForm, signature: auctionSignature },
    imports: { yard: importYard, paper: importForm, signature: importSignature },
    scrap: { yard: scrapYard, paper: scrapForm, signature: scrapSignature },
};

/** What is going on at each merchant, to know it without going there. */
const NEWS = {
    exchange: () => (here() < 0 ? t('stalls.away') : t('stalls.here', { resource: t(RESOURCES[here()]) })),
    auction: () => timeLeft(merchant().auction.endsAt),
    imports: () => t(merchant().imports.opened ? 'stalls.opened' : 'stalls.container'),
    scrap: () => t('stalls.offer', { percent: merchant().scrap.percentage }),
};

const stalls = () => `<nav class="stalls">${SCREENS.map((name) => button('screen', `<span><b>${t(name)}</b><small>${NEWS[name]()}</small></span>`, {
    value: name, css: `--im:url(${picture(`headers/${IMAGES[name]}`)})`, 'aria-pressed': screen === name ? 'true' : 'false', 'data-key': `stall-${name}`,
})).join('')}</nav>`;

function markup() {
    const { yard, paper, signature } = VIEWS[screen];

    return `<div class="fleet trade market ${screen}">${stalls()}<div class="yard"><p class="use">${t(`${screen}_use`)}</p>${yard()}</div>
        <section class="paper" aria-label="${t('order')}"><div class="doc">${paper()}</div><div class="sign">${signature()}</div></section></div>`;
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

const payload = () => Object.fromEntries(offers().map(({ resource }, index) => [resource, payment[index]]));

export const actions = {
    screen(name) {
        screen = name;
        closeDossier();
        history.replaceState(null, '', urls[name]);
        payment = [0, 0, 0];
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

    fill(index) {
        payment[index] = fill(Number(index));
        draw();
    },

    bid: () => send(urls.bid, { auction: merchant().auction.id, ...payload() }, () => {
        payment = [0, 0, 0];
        draw();
        toast(t('bid_done'));
    }),

    'open-container': () => send(urls.openContainer, payload(), () => {
        payment = [0, 0, 0];
        draw();
        toast(t('container_opened', { name: itemName(merchant().imports.opened) }));
    }),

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
    else if (name === 'pay') payment[key] = Math.min(value, Math.floor(stock(Number(key))));
    else chooseScrap(unitOf(key), value);
    draw();

    if (isFinal && input.type === 'number') input.value = ({ want: wanted, pay: payment }[name] ?? scrapping)[key] || '';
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
        payment = [0, 0, 0];
    }
    payment = payment.map((amount, index) => Math.min(amount, Math.floor(stock(index))));
    trimTrade();
    trimScrap();
}

/** The others bid too: while the player looks at the auction, it is asked for more often. */
const LOOK_EVERY = 8000;

export function start() {
    setInterval(() => {
        if (screen === 'auction' && !document.hidden) window.dispatchEvent(new Event('stratcom:refresh'));
    }, LOOK_EVERY);
}
