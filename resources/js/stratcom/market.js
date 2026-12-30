/** The hall of the market: a building with a room for each merchant, the shop in the middle, and the way to the campaign and the officers. */

import { drawScreen, patch } from './scene.js';
import { RESOURCES, store, t, urls } from './store.js';
import { $, button, link, picture, timeLeft } from './ui.js';

/** Order of the bar, after the hall itself. */
const ROOMS = ['campaign', 'shop', 'exchange', 'scrap', 'auction', 'imports', 'officers'];
const IMAGES = { campaign: 'headers/campaign', officers: 'headers/officers' };

const image = (name) => `--im:url(${picture(IMAGES[name] ?? `market/${name}`)})`;

/** What is going on in each room, to know it without going there. */
const NEWS = {
    exchange: () => {
        const { buys } = store.state.market;

        return buys ? t('stalls.here', { resource: t(RESOURCES[['metal', 'crystal', 'deuterium'].indexOf(buys)]) }) : t('stalls.away');
    },
    auction: () => timeLeft(store.state.market.auction.endsAt),
    imports: () => t(store.state.market.opened ? 'stalls.opened' : 'stalls.container'),
    scrap: () => t('stalls.offer', { percent: store.state.market.scrap }),
    shop: () => {
        const count = store.state.player.items.reduce((sum, { amount }) => sum + amount, 0);

        return count ? t('hall.shop_items', { count }) : t('hall.shop');
    },
    campaign: () => t('hall.campaign', store.state.market.missions),
    officers: () => t('hall.officers', { count: store.state.player.officers.filter(({ until }) => until).length }),
};

/** The bar that all the screens of the market share. Rooms of the same page open without loading another one. */
export function marketBar(current, rooms) {
    const home = link(urls.market, `<span><b>${t('market')}</b><small>${t('hall.home')}</small></span>`, { css: image('hall'), 'data-key': 'stall-market' });

    return `<nav class="stalls" aria-label="${t('market')}">${home}${ROOMS.map((name) => {
        const content = `<span><b>${t(name)}</b><small>${NEWS[name]()}</small></span>`;
        const rest = { css: image(name), 'data-key': `stall-${name}` };

        return rooms.includes(name)
            ? button('screen', content, { value: name, 'aria-pressed': current === name ? 'true' : 'false', ...rest })
            : link(urls[name], content, rest);
    }).join('')}</nav>`;
}

/** On phones the bar does not fit, so it moves to where the player is. */
export function showInBar(root) {
    const bar = $('.stalls', root);
    const current = $('[aria-pressed=true]', bar);
    if (current) bar.scrollLeft = current.offsetLeft - (bar.clientWidth - current.offsetWidth) / 2;
}

function markup() {
    const { auction } = store.state.market;
    const door = (name, extra = '') => link(urls[name], `${extra}<span><b>${t(name)}</b><small>${NEWS[name]()}</small></span>`, { style: `door ${name}`, css: image(name), 'data-key': `door-${name}` });
    // What is on sale at the auction is what changes most.
    const lot = `<img class="lotitem" src="${picture(`items/${auction.item}-${auction.quality}`)}" alt="${auction.name}">${auction.leading ? `<em>${t('hall.leading')}</em>` : ''}`;

    return `<div class="hall" style="--im:url(${picture('market/hall')})"><div class="building">${door('exchange')}${door('auction', lot)}${door('scrap')}${door('imports')}${door('shop')}</div>
        <div class="annex">${door('campaign')}${door('officers')}</div></div>`;
}

let isDrawn = false;

export function draw() {
    const root = $('#sc-base');

    if (isDrawn) patch(root, markup());
    else drawScreen(root, 'market', markup());
    isDrawn = true;
}
