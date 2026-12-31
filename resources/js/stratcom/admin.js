/** Administration of the server: its settings, fleets, legal texts and players, and shortcuts for trying things out. */

import { ask, query, refresh } from './api.js';
import { closeDossier, openDossier, register } from './dossiers.js';
import { clock, countdown, duration, escape, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, page, RESOURCES, store, t, urls } from './store.js';
import { $, button, heading, icon, line, link, objectImage, picture, toast } from './ui.js';

const admin = () => store.state.admin;

/** Text of the administration. Only its own pages carry them. */
function say(key, values = {}) {
    const found = key.split('.').reduce((group, part) => group?.[part], admin().text) ?? key;

    return found.replace(/:([a-z]+)/g, (match, name) => (name in values ? values[name] : match));
}

/** The part of the page that is open, and what was typed and not saved yet, by field. */
let open = decodeURIComponent(location.hash.slice(1));
let typed = {};

const has = (texts, name) => Boolean(admin().text[texts]?.[name]);
const valueOf = (name, value = '') => (name in typed ? typed[name] : value);

/* ---------- fields ---------- */

const hint = (name, values) => (has('hints', name) ? `<small>${say(`hints.${name}`, values)}</small>` : '');

/** Kinds of numbers and how small they can be. */
const LEAST = { count: 1, number: 0, decimal: 0, percent: -90 };

function field({ name, type = 'text', value = '', options, label = say(`fields.${name}`), about = {}, ...rest }) {
    const current = valueOf(name, value);
    const more = Object.entries(rest).map(([key, content]) => `${key}="${escape(content)}"`).join(' ');

    if (type === 'switch') {
        return `<label class="check"><input type="checkbox" data-plan="${name}" ${Number(current) ? 'checked' : ''}><span><b>${label}</b>${hint(name)}</span></label>`;
    }
    if (options) {
        const choices = options.map((option) => {
            const { id, name: text } = typeof option === 'object' ? option : { id: option, name: type === 'share' ? `${option}%` : option };

            return `<option value="${escape(id)}" ${String(id) === String(current) ? 'selected' : ''}>${escape(text)}</option>`;
        });

        return `<label class="field"><span>${label}</span><select data-plan="${name}">${choices.join('')}</select>${hint(name)}</label>`;
    }

    const kind = type in LEAST ? `type="number" min="${LEAST[type]}" step="${type === 'decimal' ? 'any' : 1}" inputmode="${type === 'decimal' ? 'decimal' : 'numeric'}"` : `type="${type}"`;

    return `<label class="field"><span>${label}${type === 'percent' ? ' (%)' : ''}</span><input ${kind} data-plan="${name}" value="${escape(current)}" autocomplete="off" ${more}>${hint(name, about)}</label>`;
}

const fields = (list) => `<div class="fields">${list.map(field).join('')}</div>`;

/** Fields under the title of their group. */
function grouped(list) {
    const names = [...new Set(list.map(({ group = '' }) => group))];

    return names.map((name) => `${name ? `<h2>${escape(name)}</h2>` : ''}${name === say('groups.rewards') ? use('rewards') : ''}${name === say('groups.outcomes') ? use('outcomes') : ''}${fields(list.filter(({ group = '' }) => group === name))}`).join('');
}

const use = (name, values) => (has('use', name) ? `<p class="t">${say(`use.${name}`, values)}</p>` : '');

/* ---------- orders ---------- */

/**
 * Button that sends an order, with what is in the given fields. Those that cannot be undone ask first.
 *
 * @param {{data?: object, from?: string[], sure?: string, style?: string, clears?: boolean}} options
 */
const orderButton = (label, order, { data = {}, from = [], sure = null, clears = false, style = 'plate', ...rest } = {}) =>
    button(sure ? 'ask' : 'order', label, { value: JSON.stringify({ order, data, from, clears, ...(sure && { sure, label }) }), style, ...rest });

const fieldValue = (name) => $(`#sc-base [data-plan="${name}"]`)?.value ?? '';

function run({ order, data, from, clears }) {
    const values = { ...data, ...Object.fromEntries(from.map((name) => [name, valueOf(name, fieldValue(name))])) };

    send(admin().orders[order], values, (answer) => {
        if (clears) typed = {};
        closeDossier();
        draw(clears);
        toast(answer.message);
    });
}

let asked = null;

register({
    sure: () => ({
        body: `${heading(say('ask.title'))}<p class="t">${asked.sure}</p>`,
        foot: `${button('sure', asked.label, { style: 'go red' })}${button('close', say('do.back'), { style: 'plate' })}`,
    }),
});

/* ---------- settings ---------- */

const changes = () => Object.keys(typed).length;

/** Saves everything of the page at once, whichever part is open. */
const saveAll = () => `<p class="ok"></p><div class="save">${button('undo', say('do.undo'), { style: 'plate', disabled: !changes() })}
    ${button('save', changes() > 1 ? say('do.save_count', { count: changes() }) : say('do.save'), { style: 'go', disabled: !changes() })}</div>`;

const SETTING_SYMBOLS = { general: 'list', accounts: 'mail', season: 'trophy', bases: 'anchor', influence: 'package', battles: 'swords', damaged: 'ship', expeditions: 'send', platforms: 'rig', protection: 'shield', simulated: 'user', world: 'world', climates: 'map-pin' };

const settings = () => Object.fromEntries(Object.entries(admin().sections).map(([name, list]) => [name, {
    symbol: SETTING_SYMBOLS[name],
    note: list.some((one) => one.name in typed) ? '●' : say(`notes.${name}`),
    page: () => grouped(list),
    order: saveAll,
}]));

/* ---------- rules and legal texts ---------- */

const TAGS = ['b', 'i', 'u', 'url'];

const rules = () => Object.fromEntries(Object.entries(admin().texts).map(([name, text]) => {
    const { length } = valueOf(name, text);

    return [name, {
        symbol: name === 'contact_content' ? 'message' : 'list',
        note: length ? say('notes.written', { count: number(length) }) : say('notes.empty'),
        page: () => `<div class="format">${TAGS.map((tag) => button('format', tag === 'url' ? say('format.url') : `<${tag}>${tag.toUpperCase()}</${tag}>`, { value: tag, style: 'plate', 'aria-label': say(`format.${tag}`) })).join('')}</div>
            <textarea data-plan="${name}" maxlength="50000" aria-label="${say(`parts.${name}`)}">${escape(valueOf(name, text))}</textarea>`,
        order: saveAll,
    }];
}));

/** Puts the marks for bold text and so on around what is selected. */
function format(tag) {
    const area = $('#sc-base textarea');
    const { selectionStart: start, selectionEnd: end, value } = area;
    const [before, after] = tag === 'url' ? ['[url=https://]', '[/url]'] : [`[${tag}]`, `[/${tag}]`];
    area.setRangeText(before + value.slice(start, end) + after, start, end);
    area.focus();
    area.setSelectionRange(start + before.length, end + before.length);
    onInput(area);
}

/* ---------- fleets ---------- */

const missionName = ({ type, returns }) => `${t(`missions.${type}`)}${returns ? `, ${say('list.returns')}` : ''}`;

const missionText = ({ id, player, from, to, ...mission }) => `<span class="tx"><b>${missionName(mission)}</b><small>#${id} · ${escape(player ?? say('list.unknown'))} · ${from} → ${to}</small></span>`;

function fleets() {
    const { missions, players, player, page: current, pages, total } = admin();
    const minutes = Math.max(1, Math.floor(Number(valueOf('minutes', 60)) || 1));

    const row = (mission) => `<div class="case" data-key="fleet-${mission.id}">${missionText(mission)}<time data-end="${mission.arrival}">${countdown(mission.arrival - now())}</time>
        <span class="do">${orderButton(say('do.hurry', { count: minutes }), 'hurry', { data: { mission_id: mission.id, minutes } })}${orderButton(say('do.arrive'), 'arrive', { data: { mission_id: mission.id } })}</span></div>`;
    const turn = (step, symbol, label) => button('turn', icon(symbol), { value: current + step, style: 'plate sq', 'aria-label': t(label), disabled: current + step < 1 || current + step > pages });

    const list = {
        page: () => `<div class="fields few">${field({ name: 'minutes', type: 'count', value: 60, max: 10000 })}</div>
            <h2>${say('list.fleets', { count: number(total) })}</h2>
            ${missions.map(row).join('') || `<p class="t">${say('list.no_fleets')}</p>`}
            ${pages > 1 ? `<div class="turn">${turn(-1, 'chevron-left', 'previous_page')}<span>${current} / ${pages}</span>${turn(1, 'chevron-right', 'next_page')}</div>` : ''}`,
        order: () => (total ? orderButton(say('do.arrive_all'), 'arrive-all', { data: player ? { user_id: player } : {}, sure: say('ask.arrive_all'), style: 'go' }) : ''),
    };

    return Object.fromEntries([{ id: 0, name: say('list.all_players') }, ...players]
        .map(({ id, name }) => [`p${id}`, { ...list, symbol: id ? 'user' : 'users', title: escape(name), note: '' }]));
}

/* ---------- players and problems ---------- */

const mark = (text, style = '') => `<em class="flagged ${style}">${text}</em>`;

/** Somebody on a list, with the ways to deal with the account. */
function person(user, reason, more = '') {
    const { id, name, email, since, seen, admin: isAdmin, banned } = user;
    const about = [email && escape(email), since && say('list.since', { time: clock(since) }), seen && say('list.seen', { time: clock(seen) })].filter(Boolean).join(' · ');
    const ban = isAdmin ? '' : banned
        ? orderButton(say('do.unban'), 'unban', { data: { user_id: id } })
        : orderButton(say('do.ban'), 'ban', { data: { username: name, reason, duration: 'permanent' }, sure: say('ask.ban', { name: escape(name) }) });

    return `<div class="case" data-key="user-${id}"><span class="tx"><b>${escape(name)} ${isAdmin ? mark(say('list.admin')) : ''}${banned ? mark(say('list.banned'), 'no') : ''}</b><small>${about}</small>${more}</span><span class="do">${ban}</span></div>`;
}

const nothing = () => `<p class="t">${say('list.nothing')}</p>`;

const found = (count) => (count ? say('notes.found', { count }) : say('notes.nothing'));

const lookAgain = () => `<p class="ok">${admin().dismissed ? say('list.dismissed', { count: admin().dismissed }) : ''}</p>${orderButton(say('do.look_again'), 'look-again')}`;

function sharedAddress({ ip, type, users, missions, transfers }) {
    const sent = transfers.map(({ from, to, total, count }) => `<p class="t">${say('list.transfer', { from: escape(from), to: escape(to), total: short(total), count })}</p>`).join('');
    const list = missions.map((mission) => line(`${t(`missions.${mission.mission_type}`)}<small>${escape(mission.sender_username)} → ${escape(mission.target_username)} · ${clock(mission.time_departure)}</small>`,
        [mission.metal, mission.crystal, mission.deuterium].map((amount, index) => (amount ? `<img src="${picture(RESOURCES[index])}" alt="${t(RESOURCES[index])}">${short(amount)}` : '')).join(' '))).join('');

    return `<section data-key="ip-${escape(ip)}"><h2>${say(`list.${type}`)}: ${escape(ip)}${orderButton(say('do.dismiss'), 'dismiss', { data: { type: 'shared_ip', value: ip } })}</h2>
        ${users.map((user) => person(user, say('list.multi_account'))).join('')}
        ${sent}${transfers.length === 1 ? `<p class="t warn">${say('list.one_way')}</p>` : ''}
        ${list ? `<details><summary>${say('groups.missions')} (${missions.length})</summary>${list}</details>` : ''}</section>`;
}

function suspect({ user, signals }) {
    const { round_the_clock: always, instant_expedition: again, instant_attack_reaction: reaction } = signals;
    const reasons = [
        always && say('list.around_clock', { hours: always.active_hours, rate: always.missions_per_slot_per_day, count: number(always.mission_count) }),
        again && say('list.expeditions', { count: number(again.occurrences) }),
        reaction && say('list.reactions', { count: number(reaction.occurrences) }),
    ].filter(Boolean).map((reason) => `<small class="no">${reason}</small>`).join('');

    return `${person(user, say('list.script'), reasons)}<div class="case more">${orderButton(say('do.dismiss'), 'dismiss', { data: { type: 'bot_suspect', value: user.id } })}</div>`;
}

const DETECTION = {
    signal_1: ['lookback_days', 'active_hours', 'missions_per_slot_per_day', 'min_missions_floor'],
    signal_2: ['expedition_gap_seconds', 'expedition_min_occurrences'],
    signal_3: ['attack_reaction_seconds', 'attack_reaction_min_occurrences'],
};
const DURATIONS = ['86400', '259200', '604800', '2592000', 'permanent'];

function banLine({ id, userId, player, reason, since, until, canceled, active }) {
    const end = canceled ? say('list.lifted') : until === null ? say('list.permanent') : active ? say('list.until', { time: clock(until) }) : say('list.ended');

    return `<div class="case" data-key="ban-${id}"><span class="tx"><b>${escape(player)}</b><small>${escape(reason)}</small><small>${clock(since)} · ${end}</small></span>
        ${active ? `<span class="do">${orderButton(say('do.unban'), 'unban', { data: { user_id: userId } })}</span>` : ''}</div>`;
}

function stuckLine(mission) {
    const { id, arrival, status, canProcess } = mission;

    return `<div class="case" data-key="stuck-${id}">${missionText(mission)}<span class="tx"><b class="${canProcess ? '' : 'no'}">${say(`status.${status}`)}</b><small>${say('list.late', { time: duration(now() - arrival) })}</small></span>
        <span class="do">${orderButton(say(canProcess ? 'do.process' : 'do.recover'), canProcess ? 'process' : 'recover', { data: { mission_id: id } })}</span></div>`;
}

function server() {
    const { attackBlock, bans, shared, suspects, stuck, detection, hoursLate } = admin();
    const active = bans.filter((ban) => ban.active);
    const past = bans.filter((ban) => !ban.active);
    const names = Object.values(DETECTION).flat().map((name) => `bot_detection_${name}`);

    return {
        'attack-block': {
            symbol: 'shield',
            note: attackBlock.until ? say('notes.attack_block_on', { time: clock(attackBlock.until) }) : say('notes.attack_block_off'),
            page: () => fields([
                { name: 'attack_block_until_date', type: 'date', value: attackBlock.date },
                { name: 'attack_block_until_time', type: 'time', value: attackBlock.time, about: { time: attackBlock.now } },
            ]),
            order: () => `${orderButton(say('do.block'), 'attack-block', { from: ['attack_block_until_date', 'attack_block_until_time'], clears: true, style: 'go' })}
                ${attackBlock.until ? orderButton(say('do.unblock'), 'attack-block', { data: { clear_attack_block: 1 }, clears: true }) : ''}`,
        },
        bans: {
            symbol: 'lock',
            note: say('notes.bans', { count: active.length }),
            page: () => `<h2>${say('groups.ban')}</h2>${fields([{ name: 'username' }, { name: 'reason', maxlength: 1000 }, { name: 'duration', value: DURATIONS[0], options: DURATIONS.map((id) => ({ id, name: say(`durations.${id}`) })) }])}
                <h2>${say('groups.active_bans')}</h2>${active.map(banLine).join('') || `<p class="t">${say('list.not_banned')}</p>`}
                ${past.length ? `<h2>${say('groups.past_bans')}</h2>${past.map(banLine).join('')}` : ''}`,
            order: () => orderButton(say('do.ban'), 'ban', { from: ['username', 'reason', 'duration'], clears: true, style: 'go' }),
        },
        shared: { symbol: 'users', note: found(shared.length), page: () => shared.map(sharedAddress).join('') || nothing(), order: lookAgain },
        suspects: { symbol: 'eye', note: found(suspects.length), page: () => suspects.map(suspect).join('') || nothing(), order: lookAgain },
        stuck: {
            symbol: 'ship',
            note: found(stuck.length),
            page: () => `<div class="fields few">${field({ name: 'stuck_missions_min_overdue_hours', type: 'number', value: hoursLate, max: 720 })}</div>
                ${stuck.map(stuckLine).join('') || nothing()}`,
            order: () => orderButton(say('do.save'), 'save-stuck', { from: ['stuck_missions_min_overdue_hours'], clears: true, disabled: !changes() }),
        },
        detection: {
            symbol: 'search',
            note: say('notes.detection'),
            page: () => Object.entries(DETECTION).map(([signal, list]) => `<h2>${say(`groups.${signal}`)}</h2>${fields(list.map((name) => ({ name: `bot_detection_${name}`, type: name === 'min_missions_floor' ? 'number' : 'count', value: detection[name] })))}`).join(''),
            order: () => orderButton(say('do.save'), 'save-detection', { from: names, clears: true, style: 'go', disabled: !changes() }),
        },
    };
}

/* ---------- shortcuts ---------- */

const PLACE = ['galaxy', 'system', 'position'];
const AMOUNTS = ['metal', 'crystal', 'deuterium'];

const place = () => `<div class="fields at">${PLACE.map((name) => field({ name, type: 'count', value: admin().at[name] })).join('')}</div>`;

/** Pictures of units, buildings or research with what there is now. A tap changes it. */
const tiles = (list, name, input) => `<div class="grid">${list.map(({ id, object, name: title, amount }) => orderButton(`<img src="${objectImage(object)}" alt="" loading="lazy"><b>${title}</b><em>${number(amount)}</em>`, 'change-base', {
    data: { [`${name}_${id}`]: 1 }, from: [input], style: 'change',
})).join('')}</div>`;

const change = (name, sure = false) => orderButton(say(`do.${name}`), 'change-base', { data: { [name]: 1 }, sure: sure ? say('ask.final') : null });

function shortcuts() {
    const { units, buildings, research, freeClasses, expeditionPosition } = admin();
    const at = (order, name, more = [], options = {}) => orderButton(say(`do.${name}`), order, { data: { [options.as ?? name]: 1 }, from: [...PLACE, ...more], ...options });

    return {
        presets: {
            symbol: 'chevrons-up',
            page: () => `<h2>${say('groups.presets')}</h2><div class="choices">${['set_mines', 'set_storages', 'set_shipyard', 'set_research'].map((name) => change(name)).join('')}</div>
                <h2>${say('groups.resets')}</h2><div class="choices">${['reset_buildings', 'reset_research', 'reset_units', 'reset_resources'].map((name) => change(name, true)).join('')}</div>`,
        },
        units: { symbol: 'ship', page: () => `<div class="fields few">${field({ name: 'amount_of_units', value: 1, inputmode: 'text' })}</div><p class="t">${say('hints.short_amounts')}</p>${tiles(units, 'unit', 'amount_of_units')}` },
        buildings: { symbol: 'anchor', page: () => `<div class="fields few">${field({ name: 'building_level', type: 'number', value: 1 })}</div>${tiles(buildings, 'building', 'building_level')}` },
        research: { symbol: 'search', page: () => `<div class="fields few">${field({ name: 'research_level', type: 'number', value: 1 })}</div>${tiles(research, 'research', 'research_level')}` },
        resources: {
            symbol: 'package',
            page: () => `${place()}${fields(AMOUNTS.map((name) => ({ name, value: 0 })))}<p class="t">${say('hints.amounts')}</p>`,
            order: () => `<div class="two">${at('resources', 'to_base', AMOUNTS, { as: 'update_resources_planet', style: 'go' })}${at('resources', 'to_outpost', AMOUNTS, { as: 'update_resources_moon' })}</div>`,
        },
        places: {
            symbol: 'map-pin',
            page: () => `${place()}<h2>${say('do.create_outpost')}</h2>${fields([{ name: 'moon_debris', value: '2m' }, { name: 'moon_factor', type: 'number', min: 10, max: 20 }])}`,
            order: () => `<div class="two">${at('places', 'create_base', [], { as: 'create_planet', style: 'go' })}${at('places', 'create_outpost', ['moon_debris', 'moon_factor'], { as: 'create_moon', style: 'go' })}
                ${at('places', 'delete_base', [], { as: 'delete_planet', sure: say('ask.final') })}${at('places', 'delete_outpost', [], { as: 'delete_moon', sure: say('ask.final') })}</div>`,
        },
        wreckage: {
            symbol: 'trash',
            page: () => `${place()}${fields(AMOUNTS.map((name) => ({ name, value: 0 })))}<p class="t">${say('hints.short_amounts')}</p>
                <div class="choices">${button('to-expeditions', t('missions.15'), { value: expeditionPosition, style: 'plate' })}</div>`,
            order: () => `<div class="two">${at('wreckage', 'create_wreckage', AMOUNTS, { as: 'create_debris', style: 'go' })}${at('wreckage', 'delete_wreckage', [], { as: 'delete_debris', sure: say('ask.final') })}</div>`,
        },
        give_influence: {
            symbol: 'flag',
            page: () => `${place()}<div class="fields few">${field({ name: 'dark_matter', value: 0 })}</div><p class="t">${say('hints.amounts')}</p>`,
            order: () => at('influence', 'give_influence', ['dark_matter'], { style: 'go' }),
        },
        classes: {
            symbol: 'user',
            note: say(freeClasses ? 'notes.free_classes' : 'notes.paid_classes'),
            page: () => `<div class="choices">${orderButton(say(freeClasses ? 'do.paid_classes' : 'do.free_classes'), 'change-base', { data: { [freeClasses ? 'disable_free_class_changes' : 'enable_free_class_changes']: 1 } })}
                ${orderButton(say('do.reset_class'), 'change-base', { data: { reset_character_class: 1 } })}${link(urls.classes, say('do.open_classes'), { style: 'plate' })}</div>`,
        },
        impersonate: {
            symbol: 'eye',
            page: () => `<div class="fields few">${field({ name: 'username' })}</div>`,
            order: () => button('impersonate', say('do.impersonate'), { style: 'go' }),
        },
    };
}

/* ---------- the page ---------- */

const PAGES = { settings, rules, fleets, server, shortcuts };
const PICTURES = { settings: 'officers', rules: 'imports', fleets: 'movement', server: 'overview-normal', shortcuts: 'shipyard' };

function parts() {
    const all = PAGES[admin().screen]();
    if (admin().screen === 'fleets') open = `p${admin().player}`;
    if (!all[open]) [open] = Object.keys(all);

    return all;
}

function markup() {
    const { screen, screens } = admin();
    const all = parts();
    const part = all[open];
    const order = part.order?.() ?? '';
    const tabs = Object.entries(screens).map(([name, url]) => link(url, say(`screens.${name}`), { style: 'plate', 'aria-current': name === screen ? 'page' : null })).join('');
    const rows = Object.entries(all).map(([name, { symbol, title = say(`parts.${name}`), note = say(`notes.${name}`) }]) => button('part', `${icon(symbol)}<span class="tx"><b>${title}</b><small>${note}</small></span>`, {
        value: name, style: 'seller entry', 'aria-pressed': name === open ? 'true' : 'false', 'data-key': `part-${name}`,
    })).join('');
    const title = part.title ?? say(`parts.${open}`);

    return `<div class="fleet trade admin"><div class="bar" style="--im:url(${picture(`headers/${PICTURES[screen]}`)})"><nav class="seg">${tabs}</nav></div>
        <div class="yard"><div class="sellers">${rows}</div></div>
        <section class="paper" aria-label="${title}"><div class="doc" data-key="page-${open}"><h1>${title}</h1>${use(open, { base: escape(store.state.base.name) })}${part.page()}</div>
            <div class="sign" data-key="sign-${open}" ${order ? '' : 'hidden'}>${order}</div></section></div>`;
}

let drawn = false;

export function draw(isNew = false) {
    const root = $('#sc-base');
    if (drawn && !isNew) patch(root, markup());
    else drawScreen(root, 'admin', markup());
    drawn = true;
}

/** What the server last sent for a field, to know if it really changed. */
function savedValue(name) {
    const { screen, sections, texts } = admin();
    if (screen === 'settings') return Object.values(sections).flat().find((one) => one.name === name)?.value;

    return texts?.[name];
}

export function onInput(input) {
    const { plan: name } = input.dataset;
    const value = input.type === 'checkbox' ? Number(input.checked) : input.value;

    if (String(savedValue(name) ?? '\0') === String(value)) delete typed[name];
    else typed[name] = value;
    draw();
}

/** On phones the parts are a row that is wider than the screen. */
const showPart = () => {
    const row = $('#sc-base .sellers');
    const chosen = $('#sc-base .seller[aria-pressed="true"]');
    row.scrollLeft = chosen.offsetLeft - (row.clientWidth - chosen.offsetWidth) / 2;
};

export const start = showPart;

async function look(player, current = 1) {
    Object.assign(query, { user_id: player, p: current });
    await refresh().catch((error) => toast(error.message));
    draw(true);
    showPart();
}

export const actions = {
    part(name) {
        if (admin().screen === 'fleets') {
            look(Number(name.slice(1)));
            return;
        }
        open = name;
        history.replaceState(null, '', `#${name}`);
        draw(true);
        showPart();
    },
    turn: (current) => look(admin().player, Number(current)),
    format,
    undo() {
        typed = {};
        draw(true);
    },
    save() {
        const { screen, sections, texts } = admin();
        const saved = screen === 'settings' ? Object.fromEntries(Object.values(sections).flat().map(({ name, value }) => [name, value])) : texts;
        run({ order: screen === 'settings' ? 'save-settings' : 'save-rules', data: { ...saved, ...typed }, from: [], clears: true });
    },
    order: (value) => run(JSON.parse(value)),
    ask(value) {
        asked = JSON.parse(value);
        openDossier('sure');
    },
    sure: () => run(asked),
    'to-expeditions'(position) {
        typed.position = position;
        draw(true);
    },
    async impersonate() {
        try {
            const answer = await ask(admin().orders.impersonate, { username: valueOf('username') });
            location.href = answer.url;
        } catch (error) {
            toast(error.message);
        }
    },
};

if (page === 'admin') query.screen = admin().screen;

window.addEventListener('beforeunload', (event) => {
    if (page === 'admin' && ['settings', 'rules'].includes(admin().screen) && changes()) event.preventDefault();
});
