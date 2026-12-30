/** The campaign, the shop, which also changes the class, and the officers. */

import { closeDossier, register } from './dossiers.js';
import { clock, duration, escape, itemTime, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, operations, store, t, urls } from './store.js';
import { $, button, heading, icon, line, objectImage, picture, timeLeft, toast } from './ui.js';

const SCREENS = ['campaign', 'shop', 'officers'];

/** The class has its own address, although it is a part of the shop. */
const startsAtClass = $('#sc-base')?.dataset.screen === 'classes';
let screen = startsAtClass ? 'shop' : $('#sc-base')?.dataset.screen;

const staff = () => store.state.staff;
const classOf = (id) => staff().classes.find((option) => option.id === Number(id));
const own = () => classOf(staff().class);

/** What is open on paper, for each screen. */
const open = {
    officers: new URLSearchParams(location.search).get('open') ?? 'everyone',
    campaign: 'season',
    shop: startsAtClass && store.state.staff ? `class:${(own() ?? staff().classes[0]).id}` : 'kraken:bronze',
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
    value: `class:${option.id}`,
    image: picture(`classes/${option.key}`),
    name: option.name,
    use: option.use,
    figures: option.strengths,
    mark: option.id === staff().class ? t('your_class') : '',
})).join('');

const chosenClass = () => classOf(open.shop.split(':')[1]);

function classPaper() {
    const option = chosenClass();

    return `<div><h2>${option.name}: ${t('strengths')}</h2>${strengths(option.strengths)}</div>
        <div><h2>${option.ship.name}</h2><div class="photo"><img src="${objectImage(option.ship.object)}" alt=""></div><p class="t">${option.shipUse}</p></div>`;
}

function classSignature() {
    const { cost, nextCost, fleetsAway } = staff();
    const option = chosenClass();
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

const officerOf = (key) => staff().officers.find((officer) => officer.key === key) ?? staff().officers[0];
const isEveryone = (officer) => officer.key === 'everyone';
const priceOf = (officer, period) => (isEveryone(officer) ? period.everyone : period.price);

const officerList = () => staff().officers.map((officer) => row({
    value: officer.key,
    image: picture(`staff/${officer.key}`),
    name: officer.name,
    use: officer.use,
    figures: officer.strengths,
    mark: officer.until ? timeLeft(officer.until) : '',
    style: 'person',
})).join('');

/** Everyone who comes with the whole staff, and until when they are already here. */
const roster = () => staff().officers.filter((officer) => !isEveryone(officer))
    .map(({ key, name, until }) => line(name, until ? timeLeft(until) : '–', { image: picture(`staff/${key}`) })).join('');

const savings = () => staff().periods.map(({ key, everyone, separately, discount }) => line(`${t(`periods.${key}`)} <small>(−${discount}%)</small>`,
    `<s>${number(separately)}</s> ${number(everyone)}`, { image: picture('influence') })).join('');

function officerPaper() {
    const officer = officerOf(open.officers);
    const everyone = isEveryone(officer);

    return `<div class="portrait"><img src="${picture(`staff/${officer.key}`)}" alt=""></div>
        <div class="${everyone ? 'roster' : ''}"><h2>${officer.name}</h2><p class="t">${officer.use}</p>
            ${officer.until ? line(t('hire_until'), clock(officer.until), { image: picture('time') }) : ''}
            ${everyone ? `${roster()}<h2>${t('price')}</h2>${savings()}` : ''}
            <h2>${t(everyone ? 'full_staff_bonus' : 'would_get')}</h2>${strengths(officer.strengths)}</div>`;
}

function officerSignature() {
    const officer = officerOf(open.officers);
    const { influence: owned } = store.state.player;
    const cheapest = Math.min(...staff().periods.map((period) => priceOf(officer, period)));
    const note = () => {
        if (cheapest > owned) return t('missing_influence', { amount: number(cheapest - owned) });

        return officer.until ? t('hire_extends', { name: officer.name, time: duration(officer.until - now()) }) : t('hire_not_working', { name: officer.name });
    };
    const orders = staff().periods.map((period) => button('dossier', `${t(`periods.${period.key}`)} ${influence(priceOf(officer, period))}`, {
        value: `hire:${officer.key}/${period.key}`, style: 'go', disabled: priceOf(officer, period) > owned,
    })).join('');

    return `<p class="${cheapest > owned ? '' : 'ok'}">${note()}</p><div class="two">${orders}</div>`;
}

/* ---------- shop ---------- */

const amountOf = (item, quality) => store.state.player.items.find((one) => one.item === item && one.quality === quality)?.amount ?? 0;

const itemList = () => staff().items.map(({ key, name, use, qualities }) => `<section class="goods"><h2>${name}</h2><p>${use}</p>
        <div>${qualities.map((quality) => {
        const value = `${key}:${quality.key}`;
        const amount = amountOf(key, quality.key);

        return `<div class="tile ${quality.key} ${open.shop === value ? 'on' : ''}" data-key="${value}">${button('open', `<img src="${picture(`items/${key}-${quality.key}`)}" alt="">
            <b class="q">${itemTime(quality.minutes)}</b>${amount ? `<em class="own">×${amount}</em>` : ''}<span>${t(`qualities.${quality.key}`)}<small>${influence(quality.price)}</small></span>`, {
            value, 'aria-pressed': open.shop === value ? 'true' : 'false', 'aria-label': `${name}, ${t(`qualities.${quality.key}`)}${amount ? `, ${t('owned')}: ${amount}` : ''}`,
        })}</div>`;
    }).join('')}</div></section>`).join('');

function chosenItem() {
    const [key, qualityKey] = open.shop.split(':');
    const item = staff().items.find((one) => one.key === key);
    const orders = operations().filter(({ kind, end }) => kind === item.queue && end);

    return {
        item,
        quality: item.qualities.find((one) => one.key === qualityKey),
        amount: amountOf(key, qualityKey),
        order: orders.find(({ active }) => active),
        // The orders of the arsenal move forward together.
        end: Math.max(0, ...orders.map(({ end }) => end)),
    };
}

function itemPaper() {
    const { item, quality, amount, order, end } = chosenItem();
    const isWasted = order && end - now() < quality.minutes * 60;

    return `<div class="portrait"><img src="${picture(`items/${item.key}-${quality.key}`)}" alt=""></div>
        <div><h2>${item.name}, ${t(`qualities.${quality.key}`)}</h2><p class="t">${item.use}</p>
            ${line(t('time_saved'), itemTime(quality.minutes), { image: picture('time') })}${line(t('price'), number(quality.price), { image: picture('influence') })}
            ${line(t('owned'), number(amount))}
            <h2>${t('item_goes_to')}</h2>${order
        ? `<div class="ln tall"><img src="${objectImage(order.object)}" alt=""><span>${order.name}${order.base ? `<small>${escape(order.base)}</small>` : ''}</span><b>${timeLeft(end)}</b></div>`
            + (isWasted ? `<p class="t">${t('item_wastes', { time: duration(end - now()) })}</p>` : '')
        : `<p class="t">${t(`item_idle.${item.queue}`)}</p>`}</div>`;
}

function itemSignature() {
    const { item, quality, amount, order } = chosenItem();
    const missing = quality.price - store.state.player.influence;
    const buy = button('buy-item', `${t(amount ? 'buy_again' : 'buy')} ${influence(quality.price)}`, {
        value: `${item.key}/${quality.key}`, style: amount ? 'plate' : 'go', disabled: missing > 0,
    });
    const use = amount ? button('use-item', t('use_item', { time: `−${itemTime(quality.minutes)}` }), {
        value: `${item.key}/${quality.key}`, style: 'go', disabled: !order || store.state.player.vacation,
    }) : '';

    return `<p class="${missing > 0 ? '' : 'ok'}">${missing > 0 ? t('missing_influence', { amount: number(missing) }) : t('item_kept')}</p><div class="two">${use}${buy}</div>`;
}

/** The items first, and the change of class below them. */
const shopList = () => `${itemList()}<section class="goods"><h2>${t('classes')}</h2><p>${t('classes_use')}</p></section>${classList()}`;

const isClass = () => open.shop.startsWith('class:');

/* ---------- campaign ---------- */

const REWARD_IMAGES = { portrait: 'avatars/commander', flag: 'headers/alliance', skin: 'headers/fleet1' };

const rewardImage = ({ kind, quality }) => picture(quality ? `items/${kind}-${quality}` : REWARD_IMAGES[kind] ?? kind);

const reward = (value, one, mark = '', style = '') => button('open', `<img src="${rewardImage(one)}" alt=""><span>${one.amount > 1 ? short(one.amount) : one.name}</span>${mark}`, {
    value, style: `reward ${one.quality ?? ''} ${REWARD_IMAGES[one.kind] || one.quality ? 'full' : ''} ${style}`, 'aria-pressed': open.campaign === value ? 'true' : 'false', 'aria-label': `${one.name}${one.amount > 1 ? `: ${number(one.amount)}` : ''}`,
});

const tick = () => `<i class="tick">${icon('check')}</i>`;

function campaignList() {
    const { days, level, points, pointsPerLevel, today, daily, levels, missions } = staff().campaign;

    const calendar = daily.map((one, index) => {
        const day = index + 1;

        return `<div class="${day === today ? 'now' : ''}"><small>${day === today ? t('today') : t('day_number', { day })}</small>${reward(`day:${day}`, one, day < today ? tick() : '', day < today ? 'done' : '')}</div>`;
    }).join('');

    const track = levels.map((one, index) => {
        const step = index + 1;
        const isDone = step <= level;

        return `<div class="${step === level + 1 ? 'now' : ''} ${isDone ? 'reached' : ''}">${reward(`free:${step}`, one.free, isDone ? tick() : '', isDone ? 'done' : '')}
            <b class="lv">${step}</b>${reward(`pass:${step}`, one.pass, `<i class="tick lock">${icon('lock')}</i>`, 'pass')}</div>`;
    }).join('');

    const tasks = Object.entries(missions).map(([period, list]) => `<section><h2>${t(`missions_of.${period}`)}</h2>${Object.entries(list).map(([name, [progress, goal, worth]]) => `
        <div class="task ${progress >= goal ? 'done' : ''}"><span><b>${t(`mission_names.${name}`)}</b><i style="--p:${Math.min(100, (progress / goal) * 100)}%"></i></span>
            <small>${progress >= goal ? icon('check') : `${short(progress)} / ${short(goal)}`}</small><em>${t('mission_points', { points: worth })}</em></div>`).join('')}</section>`).join('');

    return `<p class="preview">${icon('alert-triangle')}<span>${t('campaign_preview')}</span></p>
        <div class="season" style="--im:url(${picture('headers/campaign')})"><h1>${t('season_name')}</h1><p>${t('season_left', { count: days })}</p>
            <div><b>${t('season_level', { level })}</b><span>${t('season_next', { points: number(points), goal: number(pointsPerLevel), level: level + 1 })}</span></div><i style="--p:${(points / pointsPerLevel) * 100}%"></i></div>
        <h2>${t('daily_rewards')} <small>${t('daily_use')}</small></h2><div class="days">${calendar}</div>
        <h2>${t('season_rewards')}</h2><div class="track"><div class="names"><span>${t('track_free')}</span><span>${t('track_pass')}</span></div><div class="steps">${track}</div></div>
        <div class="tasks">${tasks}</div>`;
}

function campaignPaper() {
    const { level, daily, levels } = staff().campaign;
    const [part, position] = open.campaign === 'season' ? ['free', level + 1] : open.campaign.split(':');
    const one = part === 'day' ? daily[position - 1] : levels[position - 1][part];

    return `<div class="portrait ${REWARD_IMAGES[one.kind] || one.quality ? '' : 'plain'}"><img src="${rewardImage(one)}" alt=""></div>
        <div><h2>${one.name}</h2>${one.amount > 1 ? line(t('would_get'), number(one.amount)) : ''}
            <p class="t">${t(`reward_${part}_use`, { level: position, day: position })}</p></div>`;
}

const campaignSignature = () => `<p>${t('not_yet')}</p>${button('close', t('claim'), { style: 'go', disabled: true })}`;

/* ---------- screen ---------- */

const VIEWS = {
    campaign: { list: campaignList, paper: campaignPaper, signature: campaignSignature, image: 'campaign' },
    officers: { list: officerList, paper: officerPaper, signature: officerSignature, image: 'officers' },
    shop: {
        list: shopList,
        paper: () => (isClass() ? classPaper() : itemPaper()),
        signature: () => (isClass() ? classSignature() : itemSignature()),
        image: 'market',
    },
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

/** Leads to the class, which is at the end of the shop. */
export function start() {
    if (startsAtClass) $('.sellers [aria-pressed=true]')?.scrollIntoView({ block: 'center' });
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

    hire(value) {
        const [officer, period] = value.split('/');
        send(urls.hire, { officer, period }, () => {
            closeDossier();
            draw();
            toast(t('hired', { name: officerOf(officer).name }));
        });
    },

    'buy-item'(value) {
        const [item, quality] = value.split('/');
        send(urls.buyItem, { item, quality }, () => toast(t('bought', { name: staff().items.find(({ key }) => key === item).name })));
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
    hire(value) {
        const [key, periodKey] = value.split('/');
        const officer = officerOf(key);
        const period = staff().periods.find((one) => one.key === periodKey);
        const price = priceOf(officer, period);
        // Together, whoever already works stays for longer and the others start now.
        const until = Math.max(now(), officer.until ?? 0) + period.days * 86400;

        return {
            body: `${heading(t('hire_question', { name: officer.name }), t(`periods.${periodKey}`))}
                ${line(t('price'), number(price), { image: picture('influence') })}
                ${isEveryone(officer) ? line(t('you_save'), number(period.separately - price), { style: 'up' }) : ''}
                ${line(t('hire_until_new'), clock(until), { image: picture('time') })}
                <h2>${t(isEveryone(officer) ? 'full_staff_bonus' : 'would_get')}</h2>${strengths(officer.strengths)}`,
            foot: `${button('hire', `${t('hire')} ${influence(price)}`, { value, style: 'go', disabled: price > store.state.player.influence })}${back()}`,
        };
    },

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
