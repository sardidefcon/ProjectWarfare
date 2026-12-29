/** What a commander spends Influence on: the class, the officers and the shop. */

import { closeDossier, register } from './dossiers.js';
import { number } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, heading, line, objectImage, picture, toast } from './ui.js';

const SCREENS = ['classes', 'officers', 'shop'];

let screen = $('#sc-base')?.dataset.screen;

const staff = () => store.state.staff;
const classOf = (id) => staff().classes.find((option) => option.id === Number(id));
const own = () => classOf(staff().class);

/** What is open on paper, for each screen. */
const open = {
    classes: store.state.staff ? (own() ?? staff().classes[0]).id : null,
    officers: 'commander',
    shop: 'kraken:bronze',
};

const influence = (amount) => `<img src="${picture('influence')}" alt="${t('influence')}">${number(amount)}`;

const strengths = (list) => list.map(([figure, what]) => (figure ? line(what, figure) : `<div class="ln"><span>${what}</span></div>`)).join('');

/** One choice of the list, with its first figures in sight. */
const row = ({ value, image, name, use, figures, mark = '', style = '' }) => button('open', `<img src="${image}" alt="">
        <span class="tx"><b>${name}</b><small>${use}</small></span>
        <span class="figures">${figures.filter(([figure]) => figure).slice(0, 3).map(([figure, what]) => `<span><b>${figure}</b><small>${what}</small></span>`).join('')}</span>
        ${mark ? `<em>${mark}</em>` : ''}`, {
    value, style: `seller member ${style}`, 'aria-pressed': String(open[screen]) === String(value) ? 'true' : 'false', 'data-key': `${screen}-${value}`,
});

/* ---------- class ---------- */

const classList = () => staff().classes.map((option) => row({
    value: option.id,
    image: picture(`classes/${option.key}`),
    name: option.name,
    use: option.use,
    figures: option.strengths,
    mark: option.id === staff().class ? t('your_class') : '',
})).join('');

function classPaper() {
    const option = classOf(open.classes);

    return `<div><h2>${option.name}: ${t('strengths')}</h2>${strengths(option.strengths)}</div>
        <div><h2>${option.ship.name}</h2><div class="photo"><img src="${objectImage(option.ship.object)}" alt=""></div><p class="t">${option.shipUse}</p></div>`;
}

function classSignature() {
    const { cost, nextCost, fleetsAway } = staff();
    const option = classOf(open.classes);
    const isOwn = option.id === staff().class;
    const missing = isOwn ? 0 : cost - store.state.player.influence;
    const note = () => {
        if (fleetsAway) return t('fleets_away');
        if (missing > 0) return t('missing_influence', { amount: number(missing) });
        if (isOwn) return t('your_class');

        return cost ? t('class_change_price') : t('class_free_first', { amount: number(nextCost) });
    };
    const order = isOwn
        ? button('dossier', t('leave_class'), { value: 'leave-class', style: 'plate', disabled: fleetsAway })
        : button('dossier', cost ? `${t('choose_class')} ${influence(cost)}` : t('choose_class_free'), { value: `choose-class:${option.id}`, style: 'go', disabled: fleetsAway || missing > 0 });

    return `<p class="${fleetsAway || missing > 0 ? '' : 'ok'}">${note()}</p>${order}`;
}

/* ---------- officers ---------- */

const officerList = () => staff().officers.map(({ key, name, use, strengths: figures }) => row({
    value: key, image: picture(`staff/${key}`), name, use, figures, style: 'person',
})).join('');

function officerPaper() {
    const officer = staff().officers.find(({ key }) => key === open.officers);

    return `<div class="portrait"><img src="${picture(`staff/${officer.key}`)}" alt=""></div>
        <div><h2>${officer.name}</h2><p class="t">${officer.use}</p><h2>${t('would_get')}</h2>${strengths(officer.strengths)}</div>`;
}

/* ---------- shop ---------- */

const time = (minutes) => (minutes < 60 ? `${minutes}m` : `${minutes / 60}h`);

const itemList = () => staff().items.map(({ key, name, use, qualities }) => `<section class="goods"><h2>${name}</h2><p>${use}</p>
        <div>${qualities.map((quality) => {
        const value = `${key}:${quality.key}`;

        return `<div class="tile ${quality.key} ${open.shop === value ? 'on' : ''}" data-key="${value}">${button('open', `<img src="${picture(`items/${key}-${quality.key}`)}" alt="">
            <b class="q">${time(quality.minutes)}</b><span>${t(`qualities.${quality.key}`)}<small>${influence(quality.price)}</small></span>`, {
            value, 'aria-pressed': open.shop === value ? 'true' : 'false', 'aria-label': `${name}, ${t(`qualities.${quality.key}`)}`,
        })}</div>`;
    }).join('')}</div></section>`).join('');

function itemPaper() {
    const [key, qualityKey] = open.shop.split(':');
    const item = staff().items.find((one) => one.key === key);
    const quality = item.qualities.find((one) => one.key === qualityKey);

    return `<div class="portrait"><img src="${picture(`items/${key}-${qualityKey}`)}" alt=""></div>
        <div><h2>${item.name}, ${t(`qualities.${qualityKey}`)}</h2><p class="t">${item.use}</p>
            ${line(t('time_saved'), time(quality.minutes))}${line(t('price'), number(quality.price), { image: picture('influence') })}
            <p class="t">${t('speed_up_now')}</p></div>`;
}

/* ---------- screen ---------- */

const soon = (text) => `<p class="ok">${text}</p>${button('soon', t('soon'), { style: 'go', disabled: true })}`;

const VIEWS = {
    classes: { list: classList, paper: classPaper, signature: classSignature, image: 'admiral' },
    officers: { list: officerList, paper: officerPaper, signature: () => soon(t('not_hiring')), image: 'officers' },
    shop: { list: itemList, paper: itemPaper, signature: () => soon(t('not_selling')), image: 'market' },
};

function markup() {
    const { list, paper, signature, image } = VIEWS[screen];
    const tabs = SCREENS.map((name) => button('screen', t(name), { value: name, style: 'plate', 'aria-pressed': screen === name ? 'true' : 'false' })).join('');

    return `<div class="fleet trade staff ${screen}"><div class="bar" style="--im:url(${picture(`headers/${image}`)})">
            <div class="seg">${tabs}</div><p>${t(`${screen}_use`)}</p></div>
        <div class="yard"><div class="sellers">${list()}</div></div>
        <section class="paper" aria-label="${t(screen)}"><div class="doc">${paper()}</div><div class="sign">${signature()}</div></section></div>`;
}

let drawn = null;

export function draw() {
    const root = $('#sc-base');

    if (drawn === screen) patch(root, markup());
    else drawScreen(root, screen, markup());
    drawn = screen;
}

export const actions = {
    screen(name) {
        screen = name;
        closeDossier();
        history.replaceState(null, '', urls[name]);
        draw();
    },

    open(value) {
        open[screen] = value;
        draw();
        // Below the list on narrow screens, where it could go unnoticed.
        const paper = $('.staff .doc');
        if (paper.getBoundingClientRect().top > innerHeight * 0.7) paper.scrollIntoView({ behavior: 'smooth', block: 'center' });
    },

    'choose-class': (id) => send(urls.chooseClass, { characterClassId: id }, () => {
        closeDossier();
        draw();
        toast(t('class_chosen', { name: classOf(id).name }));
    }),

    'leave-class': () => send(urls.leaveClass, {}, () => {
        closeDossier();
        draw();
        toast(t('class_left'));
    }),
};

const back = () => button('close', t('back'), { style: 'plate' });

register({
    'choose-class'(id) {
        const { cost, nextCost } = staff();
        const option = classOf(id);

        return {
            body: `${heading(t('class_question', { name: option.name }), option.use)}
                ${own() ? `<p class="t">${t('class_replaces', { name: own().name })}</p>` : ''}
                ${cost ? line(t('price'), number(cost), { image: picture('influence') }) : `<p class="t">${t('class_free_first', { amount: number(nextCost) })}</p>`}
                <h2>${t('strengths')}</h2>${strengths(option.strengths)}`,
            foot: `${button('choose-class', cost ? `${t('choose_class')} ${influence(cost)}` : t('choose_class_free'), { value: id, style: 'go' })}${back()}`,
        };
    },

    'leave-class': () => ({
        body: `${heading(t('leave_class'))}<p class="t">${staff().cost ? t('leave_class_question', { amount: number(staff().cost) }) : t('leave_class_free')}</p>`,
        foot: `${button('leave-class', t('leave_class'), { style: 'go red' })}${back()}`,
    }),
});
