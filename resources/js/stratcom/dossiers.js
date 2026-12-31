/**
 * The dossier: the sheet of paper on which every order is signed.
 *
 * Each function returns the body of a dossier and its foot, where the orders are.
 */

import { menuSections, describe, discord, evacuationUrl, operationList, placeName } from './frame.js';
import { canOrder, objectsIn, orderFor } from './base.js';
import { clock, duration, escape, itemTime, number, short } from './format.js';
import { card, slots } from './looks.js';
import { patch } from './scene.js';
import { affordable, isBasePage, now, operations, RESOURCES, shortage, stock, store, t, urls } from './store.js';
import { $, amounts, button, heading, icon, line, link, objectImage, photo, picture, stepper, timeLeft } from './ui.js';

/** Which dossier is open, and what the player typed into it. */
export const dossier = { name: null, value: null, input: {} };

const objectUrl = (machineName) => `${urls.industry}?open=${machineName}`;

/** Button for the dossier of an object, which other pages have to go to the base for. */
const objectButton = (machineName, content, style = 'go') => (isBasePage()
    ? button('object', content, { value: machineName, style })
    : link(objectUrl(machineName), content, { style }));

/** How many ships it takes to bring what is missing, which the Chief of Staff works out. */
function cargoNeeded(price, count = 1) {
    const missing = RESOURCES.reduce((total, name, index) => total + Math.max(0, Math.ceil(price[index] * count - stock(index))), 0);
    const ships = store.state.cargo ?? [];
    if (!missing || !ships.length) return '';

    return `<h2>${t('cargo_needed')}</h2>${ships.map(({ object, name, capacity }) => line(name, `×${number(Math.ceil(missing / capacity))}`, { image: objectImage(object) })).join('')}`;
}

function bill(price, object, count = 1) {
    const { energy } = store.state.resources;

    return price.map((single, index) => {
        if (single <= 0) return '';

        const name = [...RESOURCES, 'electricity'][index];
        const total = single * count;
        const available = index === 3 ? (object.totalEnergy ? energy.produced : energy.free) : stock(index);
        const missing = available < total;

        return line(t(name), number(total), { image: picture(name), style: missing ? 'no' : '' })
            + (missing ? `<div class="meter" style="--p:${Math.max(0, (available / total) * 100)}%"></div>` : '');
    }).join('');
}

function shortageText({ reason, resource, amount, wait }) {
    if (reason === 'electricity') return t('needs_electricity', { amount: number(amount) });
    if (reason === 'storage') return t('over_storage', { resource: t(resource) });
    if (!Number.isFinite(wait)) return t('no_production', { resource: t(resource) });

    return t('missing', { amount: number(amount), resource: t(resource), time: `<span data-end="${now() + wait}" data-local>${duration(wait)}</span>` });
}

/** Why an order is not possible, or null. */
function obstacle(object) {
    if (object.blocked) return t(`blocked.${object.blocked}`);
    if (!object.ready) {
        const missing = object.requires.filter(({ level, current }) => current < level).map(({ name, level }) => `${name} ${level}`);
        return missing.length ? t('requires', { list: missing.join(', ') }) : t('locked');
    }

    const missing = shortage(object.price, object);
    return missing ? shortageText(missing) : null;
}

const effects = (list) => list.map(({ label, now: current, next, unit, cost }) => {
    if (unit === '%') return line(label, `<span class="up">${t('faster', { percent: Math.abs(next) })}</span>`);

    const change = next - current;
    return line(label, `${number(next)} <span class="${cost ? 'no' : 'up'}">${change >= 0 ? '+' : ''}${number(change)}</span>`);
}).join('');

const requirements = (list) => (list.length ? `<h2>${t('requirements')}</h2>${list.map(({ object, name, level, current }) => `<div class="ln">
        <img src="${objectImage(object)}" alt=""><span>${button('object', name, { value: object, style: 'txt' })}</span>
        <b class="${current < level ? 'no' : 'up'}">${current} / ${level}</b></div>`).join('')}` : '');

/** Way to the officer who allows to queue orders, when that is what is missing. */
const chiefLink = (object) => (object.blocked === 'needs_chief' ? link(`${urls.officers}?open=commander`, t('meet_chief'), { style: 'plate' }) : '');

const buttonPair = (buttons) => {
    const shown = buttons.filter(Boolean);
    return shown.length > 1 ? `<div class="two">${shown.join('')}</div>` : shown.join('');
};

/** Where a building leads to, once it exists. */
function buildingLinks(machineName) {
    const { base } = store.state;
    const open = (url, label, extra = {}) => link(url, t(label), { style: 'plate', ...extra });

    return {
        shipyard: () => open(urls.arsenal, 'open_arsenal', { 'data-screen': 'arsenal' }),
        research_lab: () => open(urls.research, 'open_research', { 'data-screen': 'research' }),
        missile_silo: () => button('dossier', t('destroy_missiles'), { value: 'missiles', style: 'plate' }),
        alliance_depot: () => open(urls.depot, 'open_depot'),
        jump_gate: () => (base.outpost ? open(urls.hub, 'open_hub') : ''),
    }[machineName]?.() ?? '';
}

function building(machineName, object) {
    const { queues } = store.state;
    const order = orderFor(machineName);
    const problem = obstacle(object);
    const status = !object.level ? t('not_built_yet')
        : order ? t('upgrading_to', { level: object.level, target: object.target - 1 }) : t('level', { level: object.level });
    const wreck = machineName === 'space_dock' ? wreckage() : { body: '', foot: '' };

    const body = `${photo(objectImage(machineName), `${escape(store.state.base.name)}, ${store.state.base.coordinates}`)}
        ${heading(object.name, status)}
        ${order?.end ? line(t('ready_in'), timeLeft(order.end), { image: picture('time') }) : ''}${wreck.body}
        ${object.effects.length ? `<h2>${t('brings', { level: object.target })}</h2>${effects(object.effects)}` : ''}
        <h2>${t('cost_of', { level: object.target })}</h2>${bill(object.price, object)}
        ${line(t('building_time'), duration(object.time), { image: picture('time') })}${cargoNeeded(object.price)}
        ${object.ready ? '' : requirements(object.requires)}
        <p class="t">${object.description}</p>`;

    const foot = `${wreck.foot}
        ${problem ? `<p>${problem}</p>` : queues.build.length ? `<p class="ok">${t('after_queue')}</p>` : ''}
        ${button('build', `${icon('chevrons-up')}${object.target > 1 ? t('upgrade_to', { level: object.target }) : t('build')}`, { value: machineName, style: 'go', disabled: Boolean(problem) })}
        ${buttonPair([
        chiefLink(object),
        object.level ? buildingLinks(machineName) : '',
        object.downgrade ? button('dossier', t('demolish', { level: object.downgrade.level }), { value: `demolish:${machineName}`, style: 'plate' }) : '',
    ])}`;

    return { body, foot };
}

function research(machineName, object) {
    const { queues } = store.state;
    const order = orderFor(machineName);
    const problem = obstacle(object);

    return {
        body: `${photo(objectImage(machineName), t('shared_research', { level: store.state.objects.research_lab?.level ?? 0 }))}
            ${heading(object.name, order ? t('upgrading_to', { level: object.level, target: object.target - 1 }) : t('level', { level: object.level }))}
            ${order?.end ? line(t('ready_in'), timeLeft(order.end), { image: picture('time') }) : ''}
            <p class="t">${object.description}</p>
            <h2>${t('cost_of', { level: object.target })}</h2>${bill(object.price, object)}
            ${line(t('research_time'), duration(object.time), { image: picture('time') })}${cargoNeeded(object.price)}
            ${object.ready ? '' : requirements(object.requires)}`,
        foot: `${problem ? `<p>${problem}</p>` : queues.research.length ? `<p class="ok">${t('after_queue')}</p>` : ''}
            ${button('study', t('research_level', { level: object.target }), { value: machineName, style: 'go', disabled: Boolean(problem) })}${chiefLink(object)}`,
    };
}

function unit(machineName, object) {
    const problem = object.limit === 0 ? null : obstacle(object);
    const max = problem ? 0 : affordable(object);
    const count = Math.min(Math.max(dossier.input.count ?? Math.min(1, max), 0), max);
    const single = object.limit === 1 && !machineName.includes('missile');

    const strong = object.strongAgainst.map(({ name, amount }) => line(name, `×${amount}`)).join('');
    const body = `${photo(objectImage(machineName), t('in_position', { count: number(object.amount) }))}
        ${heading(object.name, t('at_base', { base: escape(store.state.base.name) }))}
        ${effects(object.effects)}
        <h2>${t('strength')}</h2>${object.stats.map(({ label, value }) => line(label, number(value))).join('')}
        <h2>${count > 1 ? t('cost_many', { count: number(count) }) : t('cost_one')}</h2>${bill(object.price, object, Math.max(1, count))}
        ${line(t('building_time'), duration(object.time * Math.max(1, count)), { image: picture('time') })}${cargoNeeded(object.price, Math.max(1, count))}
        ${object.ready ? '' : requirements(object.requires)}
        ${strong ? `<h2>${t('strong_against')}</h2>${strong}` : ''}
        <p class="t">${object.description}</p>`;

    let foot;
    if (object.limit === 0) {
        foot = `<p class="ok">${t(machineName.includes('missile') ? 'silo_full' : 'one_per_base')}</p>`;
    } else if (problem || max === 0) {
        foot = `<p>${problem ?? t('locked')}</p>${button('make', t('build'), { value: machineName, style: 'go', disabled: true })}`;
    } else {
        const choice = single ? '' : `<div class="pick">${stepper('count', count, max)}${button('all', t('max', { count: number(max) }), { value: max, style: 'plate' })}</div>
            <input type="range" min="1" max="${max}" value="${count}" data-input="count" aria-label="${t('quantity')}">`;
        foot = `${choice}${button('make', t('build_count', { count: number(count) }), { value: machineName, style: 'go', disabled: count < 1 })}`;
    }

    return { body, foot };
}

/** Damaged ships in the Dry Dock. */
function wreckage() {
    const { wreck } = store.state;
    if (!wreck) return { body: '', foot: '' };

    const ships = wreck.ships.map(({ object, name, amount }) => line(name, number(amount), { image: objectImage(object) })).join('');
    const time = wreck.completed ? line(t('repairs_done'), '✓')
        : wreck.repairing ? line(t('repairs_done_in'), timeLeft(wreck.repaired), { image: picture('time') })
            : line(t('sinks_in'), timeLeft(wreck.sinks), { image: picture('time') });

    const foot = wreck.blocked ? `<p>${t('wreck_blocked')}</p>`
        : wreck.repairing || wreck.completed
            ? button('repairs', t('collect'), { value: 'completeRepairs', style: 'plate' })
            : buttonPair([
                button('repairs', t('repair'), { value: 'startRepairs', style: 'go', disabled: !wreck.canRepair }),
                button('dossier', t('scuttle'), { value: 'scuttle', style: 'plate' }),
            ]);

    return { body: `<h2>${t('damaged_ships')}</h2>${ships}${time}`, foot };
}

/** Asks before something that cannot be undone. */
const confirmation = (title, text, details, confirm, back) => ({
    body: `${heading(title)}<p class="t">${text}</p>${details}`,
    foot: `${confirm}${back}`,
});

const dossiers = {
    object(machineName) {
        const object = store.state.objects?.[machineName];
        if (!object) return null;

        return { building, research, unit }[object.kind](machineName, object);
    },

    demolish(machineName) {
        const object = store.state.objects[machineName];
        if (!object?.downgrade) return null;

        const { level, price, time } = object.downgrade;
        const missing = shortage(price);

        return confirmation(object.name, t('demolish_question', { name: object.name, level }),
            `<h2>${t('demolish_price')}</h2>${bill(price, object)}${line(t('building_time'), duration(time), { image: picture('time') })}`,
            (missing ? `<p>${shortageText(missing)}</p>` : '')
                + button('demolish', t('demolish', { level }), { value: machineName, style: 'go red', disabled: Boolean(missing) }),
            button('object', t('back'), { value: machineName, style: 'plate' }));
    },

    scuttle: () => confirmation(t('scuttle'), t('scuttle_question'), '',
        button('repairs', t('scuttle'), { value: 'scuttle', style: 'go red' }), button('object', t('back'), { value: 'space_dock', style: 'plate' })),

    missiles() {
        const { objects } = store.state;
        const row = (machineName) => `<h2>${objects[machineName].name}</h2>${stepper(machineName, dossier.input[machineName] ?? 0, objects[machineName].amount)}`;
        const chosen = (dossier.input.interplanetary_missile ?? 0) + (dossier.input.anti_ballistic_missile ?? 0);

        return {
            body: `${heading(t('missiles'))}${['interplanetary_missile', 'anti_ballistic_missile']
                .map((machineName) => line(objects[machineName].name, number(objects[machineName].amount), { image: objectImage(machineName) })).join('')}
                ${row('interplanetary_missile')}${row('anti_ballistic_missile')}`,
            foot: `<p>${t('destroy_question')}</p>${button('destroy-missiles', t('destroy_missiles'), { style: 'go red', disabled: !chosen })}
                ${button('object', t('back'), { value: 'missile_silo', style: 'plate' })}`,
        };
    },

    resource(index) {
        const { resources, objects } = store.state;
        if (Number(index) === 3) return electricity(resources.energy, objects);
        if (Number(index) === 4) return influence();

        const position = Number(index);
        const name = RESOURCES[position];
        const { [position]: rate } = resources.perHour;
        const { [position]: storage } = resources.storage;
        const amount = stock(position);
        const producer = ['metal_mine', 'crystal_mine', 'deuterium_synthesizer'][position];
        const depot = ['metal_store', 'crystal_store', 'deuterium_store'][position];
        const full = amount >= storage ? t('full_now') : rate > 0 ? duration(((storage - amount) / rate) * 3600) : t('never');

        return {
            body: `${photo(objectImage(producer), escape(store.state.base.name))}
                ${heading(t(name), t('in_storage', { amount: number(amount) }))}
                <h2>${t('at_this_base')}</h2>
                ${line(t('per_hour_long'), number(rate), { style: 'up' })}${line(t('per_day'), number(rate * 24), { style: 'up' })}
                ${line(t('storage'), number(storage))}${line(t('full_in'), full, { image: picture('time') })}
                <h2>${t('all_bases')}</h2>
                ${store.state.bases.map((base) => line(escape(base.name), number(base.current ? amount : base.stock[position]))).join('')}`,
            foot: store.state.base.outpost ? '' : `<div class="two">${objectButton(producer, t('produce_more'))}${objectButton(depot, t('store_more'))}</div>
                ${link(urls.production, t('open_production'), { style: 'plate' })}`,
        };
    },

    bases() {
        const { bases, player } = store.state;
        const planets = bases.filter(({ outpost }) => !outpost).length;
        const list = bases.map((base) => button('go-base', `<img src="${base.image}" alt="">
            <span><b>${escape(base.name)}</b> <small>${base.coordinates}, ${base.climate.toLowerCase()}</small>
            <span class="rs">${RESOURCES.map((name, index) => `<span><img src="${picture(name)}" alt="${t(name)}">${short(base.current ? stock(index) : base.stock[index])}</span>`).join('')}</span>
            ${base.building ? `<small>${base.building.name} ${base.building.level}, ${timeLeft(base.building.end)}</small>` : `<span class="id">${t('builders_free')}</span>`}
            ${base.wreck ? `<span class="id">${icon('alert-triangle')} ${t('wreckage')}</span>` : ''}</span>`, {
            value: base.id, style: 'baseitem', 'aria-current': base.current ? 'true' : null,
        })).join('');

        return {
            body: `${heading(t('your_bases'), t('bases_count', { count: planets, max: player.maxBases }))}<div class="list">${list}</div>`,
            foot: `${link(urls.bases, t('open_table'), { style: 'plate' })}${button('dossier', t('base_details'), { value: 'details', style: 'plate' })}`,
        };
    },

    details() {
        const { base } = store.state;

        return {
            body: `${photo(base.image, base.coordinates)}${heading(escape(base.name), base.climate)}
                ${base.move ? line(t('moving', { target: base.move.target }), timeLeft(base.move.end), { image: picture('time') }) : ''}
                ${line(t('plots'), `${number(base.plots.used)} / ${number(base.plots.max)}`)}
                ${line(t('temperature'), `${base.temperature[0]} °C – ${base.temperature[1]} °C`)}
                ${base.climateEffects ? `<h2>${t('climate')}</h2><p class="t">${base.climateEffects}</p>` : ''}
                <h2>${t('rename')}</h2>
                <form class="pick" data-form="rename"><input type="text" name="name" maxlength="20" value="${escape(dossier.input.name ?? base.name)}" data-input="name" aria-label="${t('new_name')}"><button class="plate">${t('rename')}</button></form>`,
            foot: (base.move ? button('cancel-move', t('cancel_move'), { style: 'plate' }) : '') + buttonPair([
                link(urls.production, t('open_production'), { style: 'plate' }),
                button('dossier', t('abandon'), { value: 'abandon', style: 'plate' }),
            ]),
        };
    },

    abandon() {
        const { base, bases } = store.state;
        const own = bases.filter(({ outpost }) => !outpost);
        const isOnly = !base.outpost && own.length < 2;
        const hasOutpost = !base.outpost && bases.some(({ outpost, coordinates }) => outpost && coordinates === base.coordinates);

        return {
            body: `${photo(base.image, base.coordinates)}${heading(t('abandon_question', { name: escape(base.name) }), base.climate)}
                <p class="t">${isOnly ? t('abandon_only') : t('abandon_use')}</p>
                ${!isOnly && hasOutpost ? `<p class="t">${t('abandon_outpost')}</p>` : ''}
                ${isOnly ? '' : `<form id="sc-abandon" data-form="abandon"><input type="hidden" name="id" value="${base.id}">
                    <label class="field"><span>${t('abandon_password')}</span><input type="password" name="password" required autocomplete="current-password" data-input="password" value="${escape(dossier.input.password ?? '')}"></label></form>`}`,
            foot: `${isOnly ? '' : `<button class="go red" form="sc-abandon">${t('abandon')}</button>`}${button('dossier', t('back'), { value: 'details', style: 'plate' })}`,
        };
    },

    operation(key) {
        const operation = operations().find((item) => item.key === key);
        if (!operation) return null;

        return operation.kind === 'fleet' ? fleet(operation) : queueItem(operation);
    },

    operations: () => ({ body: `${heading(t('operations'))}<div class="rows" id="sc-operation-list">${operationList()}</div>` }),

    /** What can be built at this base, the soonest first. */
    suggestions() {
        const list = ['industry', 'harbor'].flatMap(objectsIn)
            .filter(([machineName, object]) => object.ready && !object.blocked && !orderFor(machineName))
            .map(([machineName, object]) => ({ machineName, object, wait: shortage(object.price, object)?.wait ?? 0 }))
            .sort((a, b) => a.wait - b.wait || a.object.time - b.object.time);

        return {
            body: `${heading(t('what_to_build'), t('soonest_first', { base: escape(store.state.base.name) }))}
                ${list.map(({ machineName, object, wait }) => `<div class="ln tall"><img src="${objectImage(machineName)}" alt="">
                    <span><b>${object.name}</b><br><small>${wait ? (Number.isFinite(wait) ? t('in_time', { time: duration(wait) }) : t('locked')) : t('to_build', { time: duration(object.time) })}</small></span>
                    ${canOrder(object)
            ? button('build', `${icon('chevrons-up')}${object.target}`, { value: machineName, style: 'go', 'aria-label': `${object.name}, ${t('upgrade_to', { level: object.target })}` })
            : button('object', t('see'), { value: machineName, style: 'plate' })}</div>`).join('')}`,
        };
    },

    menu() {
        const { player } = store.state;
        const points = number(player.points);

        return {
            body: `${card(player.look, player.name, player.rank ? t('points_rank', { points, rank: number(player.rank) }) : t('points_only', { points }))}
                ${player.confirmEmailBy ? link(urls.confirmEmail, `${icon('mail')}${t('confirm_email')}`, { style: 'go' }) : ''}
                ${discord('plate discord', t('discord'))}
                <h2>${t('looks.yours')}</h2>${slots()}${cards()}
                ${line(t('class'), player.class ?? t('no_class'))}
                ${player.classChangeUntil ? line(t('commander.gift'), timeLeft(player.classChangeUntil), { image: picture('time') }) : ''}
                ${line(t('influence'), number(player.influence), { image: picture('influence') })}${menuSections()}`,
        };
    },
};

/** The inventory draws its own way in, as it knows what there is. */
let cards = () => '';
export const setCards = (draw) => { cards = draw; };

/** Screens add the dossiers that only they have. */
export const register = (more) => Object.assign(dossiers, more);

const influence = () => ({
    body: `${photo(picture('items/influence-2'), t('influence'))}
        ${heading(t('influence'), t('influence_owned', { amount: number(store.state.player.influence) }))}
        <p class="t">${t('influence_use')}</p>`,
    foot: link(`${urls.shop}?go=packs`, t('get_influence'), { style: 'go' }) + buttonPair([link(urls.officers, t('open_officers'), { style: 'plate' }), link(urls.shop, t('open_shop'), { style: 'plate' })]),
});

function electricity(energy, objects) {
    // The effects of the next level also say what the current one does.
    const share = (cost) => Object.values(objects ?? {}).flatMap((object) => (object.effects ?? [])
        .filter((effect) => effect.key === (cost ? 'energy_used' : 'energy') && effect.now > 0)
        .map((effect) => line(object.name, number(effect.now), { style: cost ? 'no' : 'up' }))).join('');
    const factor = Math.round(energy.factor);

    return {
        body: `${photo(objectImage('solar_plant'), escape(store.state.base.name))}
            ${heading(t('electricity'), factor < 100 ? t('low_power', { percent: factor }) : t('enough_power'))}
            <h2>${t('produced')}</h2>${share(false)}${line(t('electricity'), number(energy.produced), { style: 'up' })}
            <h2>${t('used')}</h2>${share(true)}${line(t('electricity'), number(energy.used), { style: 'no' })}
            <h2>${t('available')}</h2>${line(t('electricity'), number(energy.free), { style: energy.free < 0 ? 'no' : 'up' })}`,
        foot: store.state.base.outpost ? '' : `${objectButton('solar_plant', t('produce_more'))}${link(urls.production, t('open_production'), { style: 'plate' })}`,
    };
}

function fleet(operation) {
    const { title, image, hostile } = describe(operation);
    const { from, to, end, home, units, unitCount, cargo, holding, recallable, id } = operation;
    const ships = units
        ? units.map(({ object, name, amount }) => line(name, number(amount), { image: objectImage(object) })).join('')
        : line(t('ship_count'), number(unitCount));
    const load = cargo ? amounts(cargo) : '';

    return {
        body: `${photo(image, operation.mission)}${heading(title, t('from_to', { from: placeName(from), to: placeName(to) }))}
            ${line(t(holding ? 'leaves_in' : 'arrives_in'), timeLeft(end), { image: picture('time') })}${line(t('at'), clock(end))}${home ? line(t('back_home'), clock(home)) : ''}
            ${line(`${from.coordinates} → ${to.coordinates}`, '')}
            <h2>${t('ships')}</h2>${ships}${load ? `<h2>${t('cargo')}</h2>${load}` : ''}
            ${hostile ? `<p class="t">${t(operation.drill ? 'story.drill_fake' : 'risk')}</p>` : ''}`,
        foot: hostile
            ? `${link(evacuationUrl(operation), `${icon('anchor')}${t('move_fleet')}`, { style: 'go' })}${link(urls.defenses, `${icon('shield')}${t('show_defenses')}`, { style: 'plate', 'data-screen': 'defenses' })}`
            : `${recallable ? button('recall', `${icon('arrow-back-up')}${t('recall')}`, { value: id, style: 'go' }) : ''}${link(urls.movement, t('all_fleets'), { style: 'plate' })}`,
    };
}

/** Items of the shop that would shorten an order in progress. */
const itemButtons = (kind) => store.state.player.items.filter(({ queue }) => queue === kind)
    .map(({ item, quality, name, minutes, amount }) => button('use-item', `<img src="${picture(`items/${item}-${quality}`)}" alt="">${t('use_item', { time: `−${itemTime(minutes)}` })} <small>×${amount}</small>`, {
        value: `${item}/${quality}`, style: 'plate item', 'aria-label': `${t('use_now')}: ${name}, ${itemTime(minutes)}`,
    }));

function queueItem(operation) {
    const { title, subtitle, image } = describe(operation);
    const { kind, end, influence, halved, active, key } = operation;
    const canFinish = halved && kind !== 'research';
    const price = `<img src="${picture('influence')}" alt="${t('influence')}"> ${number(influence ?? 0)}`;

    return {
        body: `${photo(image, operation.base ? escape(operation.base) : '')}${heading(title, subtitle)}
            ${end ? line(t('ready_in'), timeLeft(end), { image: picture('time') }) + line(t('ready_at'), clock(end)) : `<p class="t">${t('queued')}</p>`}
            ${kind === 'units' && active ? line(t('next_unit'), timeLeft(operation.nextUnit)) : ''}
            ${kind === 'units' ? `<p class="t">${t('no_cancel')}</p>` : ''}`,
        foot: `${active && influence ? button('speed-up', t(canFinish ? 'complete' : 'halve', { amount: price }), { value: key, style: 'go' }) : ''}
            ${active && end ? `<div class="items">${itemButtons(kind).join('')}</div>` : ''}
            ${kind === 'units' ? '' : button('cancel-order', `${icon('x')}${t('cancel_order')}`, { value: key, style: 'plate' })}`,
    };
}

/** Draws the open dossier again, for example after new state arrived. */
export function drawDossier() {
    const sheet = $('#sc-sheet');
    const content = dossier.name ? dossiers[dossier.name](dossier.value) : null;

    $('#sc-scrim').className = content ? 'on' : '';
    if (!content) {
        dossier.name = null;
        sheet.hidden = true;
        return;
    }

    // An open dossier only changes where it has to, so that taps and typing are not lost.
    if (sheet.hidden) sheet.innerHTML = '';
    patch(sheet, `<div class="grab"></div>${button('close', icon('x'), { style: 'shut', 'aria-label': t('close') })}
        <div class="doc">${content.body}</div>${content.foot?.trim() ? `<div class="sign">${content.foot}</div>` : ''}`);
    sheet.hidden = false;
}

export function openDossier(name, value = null) {
    Object.assign(dossier, { name, value, input: {} });
    // Hiding it first restarts the animation and the scroll position.
    $('#sc-sheet').hidden = true;
    void $('#sc-sheet').offsetWidth;
    drawDossier();
}

export function closeDossier() {
    dossier.name = null;
    drawDossier();
}

/** Seal on the paper once an order went through. */
export function stamp(text) {
    const seal = document.createElement('div');
    seal.className = 'stamp';
    seal.textContent = text;
    $('#sc-sheet').append(seal);
    setTimeout(() => seal.remove(), 1100);
}
