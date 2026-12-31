/** The inventory, which opens from the profile on every page: all that the player owns and can use when they want. */

import { dossier, drawDossier, register, setCards } from './dossiers.js';
import { clock, duration, effect, escape } from './format.js';
import { send } from './orders.js';
import { now, operations, store, t, urls } from './store.js';
import { button, heading, icon, link, picture, timeLeft, toast } from './ui.js';

const player = () => store.state.player;

/** Things that come only once have their own way to be used. */
const OFFICER = 'officer';
const CLASS_CHANGE = 'class';

const hasClassChange = () => player().classChangeUntil > now();

const things = () => [
    ...(store.state.story?.officerDays ? [{ key: OFFICER, group: 'special', image: 'staff/commander', name: t('story.officer_week'), figure: t('days', { days: store.state.story.officerDays }), amount: 1 }] : []),
    ...(hasClassChange() ? [{ key: CLASS_CHANGE, group: 'special', image: 'classes/warrior', name: t('commander.gift'), figure: timeLeft(player().classChangeUntil), amount: 1 }] : []),
    ...player().items.map((item) => ({
        ...item, key: `${item.item}/${item.quality}`, group: item.queue ? 'time_items' : 'boosters', image: `items/${item.item}-${item.quality}`, figure: effect(item),
    })),
];

const itemCount = () => things().reduce((sum, { amount }) => sum + amount, 0);

/** What an item that saves time would shorten, or why it cannot be used. */
function timeNote({ queue, minutes }) {
    const orders = operations().filter(({ kind, end }) => kind === queue && end);
    const order = orders.find(({ active }) => active);
    if (!order) return { problem: t(`item_idle.${queue}`) };

    // The orders of the arsenal move forward together.
    const end = Math.max(...orders.map((one) => one.end));

    return { note: `${t('item_goes_to')}: ${order.name}, ${timeLeft(end)}. ${end - now() < minutes * 60 ? t('item_wastes', { time: duration(end - now()) }) : ''}` };
}

function boosterNote({ active, quality, days }) {
    const { base } = store.state;
    if (base.outpost) return { problem: t('production_outpost') };
    if (active && active.quality !== quality) return { problem: t('booster_other') };

    return { note: `${t('booster_here', { base: escape(base.name) })}, ${t('days', { days })}. ${active ? t('booster_longer') : ''}` };
}

/** What is said about the chosen thing, and the button that uses it. */
function sign(thing) {
    const say = (name, use, { note = '', problem = '' }) => `<p class="ok"><b>${name}</b><br>${use}</p>${note || problem ? `<p class="${problem ? '' : 'ok'}">${problem || note}</p>` : ''}`;
    const paused = player().vacation ? { problem: t('blocked.vacation') } : null;

    if (thing.key === OFFICER) {
        const state = paused ?? { note: `${t('story.officer_until')} ${clock(now() + store.state.story.officerDays * 86400)}` };

        return say(thing.name, t('story.officer_note'), state) + button('use-officer', t('story.officer_start'), { style: 'go', disabled: Boolean(paused) });
    }
    if (thing.key === CLASS_CHANGE) return say(thing.name, `${t('commander.gift_ends')} ${timeLeft(player().classChangeUntil)}`, {}) + link(urls.classes, t('choose_class_free'), { style: 'go' });

    const state = paused ?? (thing.queue ? timeNote(thing) : boosterNote(thing));

    return say(`${thing.name}, ${t(`qualities.${thing.quality}`)}`, thing.use, state)
        + button('use-item', thing.queue ? t('use_item', { time: effect(thing) }) : `${t('activate')} ${effect(thing)}`, { value: thing.key, style: 'go', disabled: Boolean(state.problem) });
}

const tile = ({ key, image, name, quality, figure, amount }, isChosen) => button('inventory-item', `<img src="${picture(image)}" alt=""><b class="q">${figure}</b>${amount > 1 ? `<em>×${amount}</em>` : ''}<span>${name}</span>`, {
    value: key, style: quality ?? 'special', 'aria-pressed': isChosen ? 'true' : 'false', 'data-key': `inventory-${key}`,
    'aria-label': `${name}${quality ? `, ${t(`qualities.${quality}`)}` : ''}, ×${amount}`,
});

/** Two ways out of the profile, over the rest of the menu. */
function profileCards() {
    const count = itemCount();
    const card = (image, name, use) => `<img src="${picture(image)}" alt=""><span><b>${name}</b><small>${use}</small></span>`;

    return `<div class="doorways">${button('dossier', card('market/imports', t('inventory.title'), count ? t('inventory.count', { count }) : t('inventory.none')), { value: 'inventory' })}${link(urls.settings, card('headers/officers', t('settings'), t('inventory.settings_use')))}</div>`;
}

export const actions = {
    'inventory-item'(key) {
        dossier.input.item = key;
        drawDossier();
    },
    'use-officer': () => send(urls.startOfficer, {}, () => {
        toast(t('story.officer_started'));
    }),
};

setCards(profileCards);

register({
    inventory() {
        const all = things();
        const chosen = all.find(({ key }) => key === dossier.input.item) ?? all[0];
        const groups = ['special', 'time_items', 'boosters'].map((group) => [group, all.filter((thing) => thing.group === group)]).filter(([, list]) => list.length);
        const ways = `<div class="two">${button('menu', t('back'), { style: 'plate' })}${link(urls.shop, t('open_shop'), { style: 'plate' })}</div>`;

        return {
            body: `<div class="inventory">${heading(t('inventory.title'), t('at_base', { base: escape(store.state.base.name) }))}
                ${chosen ? '' : `<p class="t">${icon('package')} ${t('inventory.empty')}</p>`}
                ${groups.map(([group, list]) => `<h2>${t(group === 'special' ? 'inventory.special' : group)}</h2><div class="kit">${list.map((thing) => tile(thing, thing === chosen)).join('')}</div>`).join('')}</div>`,
            foot: `${chosen ? sign(chosen) : ''}${ways}`,
        };
    },
});
