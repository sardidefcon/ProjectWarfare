/** The alliance: its members, applications, ranks and settings, and the other alliances there are. */

import { actions as contactActions, commanderBody, commanderOrders, commanderRow, membersCount, presence, remember, showChosen } from './contacts.js';
import { closeDossier, dossier, openDossier, register } from './dossiers.js';
import { clock, duration, escape, number, short } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, store, t, urls } from './store.js';
import { $, button, field, heading, icon, line, link, picture, toast } from './ui.js';

const PERMISSIONS = [
    'see_members', 'see_member_online_status', 'see_applications', 'edit_applications', 'send_circular_msg',
    'kick_user', 'manage_ally', 'manage_classes', 'right_hand', 'delete_ally',
];
const TEXTS = { internal: 'internalText', external: 'text', application: 'applicationText' };

const state = () => store.state.alliance;
const own = () => state().own;
const may = (permission) => own()?.may.includes(permission) ?? false;
const isMe = ({ id }) => id === store.state.player.id;

let tab = null;
const CHOSEN = '.pages [aria-pressed=true]';

/** Order by which the members are listed. */
let sorting = 'points';

const SORTINGS = {
    points: (a, b) => b.points - a.points,
    name: (a, b) => a.name.localeCompare(b.name),
    title: (a, b) => title(a).localeCompare(title(b)),
    joined: (a, b) => a.joined - b.joined,
    presence: (a, b) => (b.seen ?? 0) - (a.seen ?? 0),
};

/** Sections of the screen, with how many things each one holds. */
function tabs() {
    if (!own()) return [['list', state().list.length]];

    return [
        ['members', own().team.length],
        ...(may('see_applications') ? [['applications', own().applications.length]] : []),
        ['ranks', own().ranks.length],
        ['texts', null],
        ['list', state().list.length],
    ];
}

const rankOf = (id) => own().ranks.find((rank) => rank.id === Number(id));
const title = ({ founder, rankId }) => (founder ? own().founderTitle : rankOf(rankId)?.name ?? own().newcomerTitle);
const memberOf = (id) => own()?.team.find((member) => member.id === Number(id));

/** Only addresses that a browser can open safely. */
const isAddress = (url) => /^https?:\/\//i.test(url ?? '');

const logo = ({ logo: url, tag }) => (isAddress(url)
    ? `<img class="crest" src="${escape(url)}" alt="" referrerpolicy="no-referrer">`
    : `<i class="crest">${escape([...tag].slice(0, 3).join('').toUpperCase())}</i>`);

/* ---------- screen ---------- */

const plate = (name, symbol, label) => button('dossier', `${icon(symbol)}${label}`, { value: name, style: 'plate' });

function head() {
    const alliance = own();
    if (!alliance) {
        const { freeAt } = state();

        return `<div class="hero" style="--im:url(${picture('headers/alliance')})"><div><h1>${t('no_alliance')}</h1><p>${t(freeAt ? 'alliance_wait' : 'no_alliance_use', { time: freeAt ? duration(freeAt - now()) : '' })}</p></div>
            ${freeAt ? '' : button('dossier', `${icon('plus')}${t('found_alliance')}`, { value: 'found', style: 'go' })}</div>`;
    }

    return `<div class="hero" style="--im:url(${picture('headers/alliance')})">${logo(alliance)}
        <div><h1>[${escape(alliance.tag)}] ${escape(alliance.name)}</h1>
            <p>${[alliance.rank && t('rank', { rank: number(alliance.rank) }), t('points_only', { points: short(alliance.points) }), membersCount(alliance.members), t(alliance.open ? 'alliance_open' : 'alliance_closed')].filter(Boolean).join(' · ')}</p></div>
        <div class="tools">${link(`${urls.chat}?allianceId=${alliance.id}`, `${icon('message')}${t('chat.alliance')}`, { style: 'plate' })}
            ${may('send_circular_msg') ? plate('circular', 'send', t('circular')) : ''}
            ${isAddress(alliance.homepage) ? link(alliance.homepage, `${icon('world')}${t('homepage')}`, { style: 'plate', target: '_blank', rel: 'noopener noreferrer' }) : ''}
            ${may('manage_ally') ? plate('settings', 'list', t('settings')) : ''}
            ${alliance.isFounder ? '' : plate('leave', 'arrow-back-up', t('leave'))}</div></div>`;
}

const sections = {
    members() {
        const online = own().team.filter((member) => member.online).length;
        const total = own().team.reduce((sum, { points }) => sum + points, 0);
        const sort = (name, label, style) => button('sort', label, { value: name, style, 'aria-pressed': sorting === name ? 'true' : 'false' });
        const seesPresence = may('see_member_online_status');

        const rows = [...own().team].sort(SORTINGS[sorting]).map((member, index) => button('dossier', `<span class="nr">${index + 1}</span>
            <b class="name"><i class="dot ${member.online ? 'here' : ''}"></i>${escape(member.name)}</b><span class="title">${escape(title(member))}</span><b class="points">${short(member.points)}</b>
            <span class="rank">${member.rank ? number(member.rank) : '–'}</span><span class="home">${member.home ?? '–'}</span><span class="joined">${clock(member.joined).split(',')[0]}</span>
            <span class="seen">${presence(member) || '–'}</span>`, { value: `member:${member.id}`, style: 'tr', 'data-key': `member-${member.id}` })).join('');

        return `${own().internalText ? `<div class="notice"><h3>${t('internal_text')}</h3><p class="lines-kept">${escape(own().internalText)}</p></div>` : ''}
            <p class="totals">${t('points_together', { points: number(total) })} · ${t('points_average', { points: number(total / own().team.length) })}${seesPresence ? ` · ${t('members_online', { count: online })}` : ''}</p>
            <div class="members"><div class="tr th"><span class="nr">#</span>${sort('name', t('name'), 'name')}${sort('title', t('position'), 'title')}
                ${sort('points', t('points'), 'points')}<span class="rank">${t('ranking')}</span><span class="home">${t('first_base')}</span>${sort('joined', t('joined'), 'joined')}
                ${sort('presence', t('presence'), 'seen')}</div>${rows}</div>`;
    },

    applications() {
        const rows = own().applications.map(({ id, message, time, commander }) => commanderRow({ ...commander, id }, {
            subtitle: message ? `“${escape(message)}”` : clock(time),
            dossierName: 'application',
            end: may('edit_applications') ? button('accept', t('accept'), { value: id, style: 'go' }) + button('reject', icon('x'), { value: id, style: 'plate sq', 'aria-label': t('reject') }) : '',
        }));

        return `<div class="stack">${rows.join('') || `<p class="nothing">${t('no_applications')}</p>`}</div>`;
    },

    ranks() {
        const row = ({ id, name, may: allowed }, members, action) => {
            const content = `<span class="q">${members}</span><span class="tx"><b>${escape(name)}</b><small>${allowed === null ? t('may_everything') : allowed.length ? PERMISSIONS.filter((permission) => allowed.includes(permission)).map((permission) => t(`permissions.${permission}`)).join(', ') : t('may_nothing')}</small></span>`;

            return action ? button('dossier', content, { value: `rank:${id}`, style: 'line rank-line', 'data-key': `rank-${id}` }) : `<div class="line rank-line">${content}</div>`;
        };
        const membersWith = (rankId) => own().team.filter((member) => !member.founder && (member.rankId ?? null) === rankId).length;

        return `<div class="stack">${row({ name: own().founderTitle, may: null }, 1)}
            ${own().ranks.map((rank) => row(rank, membersWith(rank.id), may('manage_ally'))).join('')}
            ${row({ name: own().newcomerTitle, may: [] }, membersWith(null))}
            ${may('manage_ally') ? button('dossier', `${icon('plus')}${t('new_rank')}`, { value: 'rank', style: 'go' }) : ''}</div>`;
    },

    texts: () => `<div class="stack">${Object.entries(TEXTS).map(([name, key]) => `<div class="notice"><h3>${t(`${name}_text`)}
        ${may('manage_ally') ? button('dossier', t('edit'), { value: 'texts', style: 'plate' }) : ''}</h3>
        <p class="lines-kept">${own()[key] ? escape(own()[key]) : t('no_text')}</p></div>`).join('')}</div>`,

    list() {
        const rows = state().list.map((alliance) => {
            const { id, rank, points, members, open } = alliance;
            const mark = id === own()?.id ? t('yours') : state().applied.includes(id) ? t('applied') : t(open ? 'alliance_open' : 'alliance_closed');

            return button('dossier', `<span class="nr">${rank ? number(rank) : '–'}</span>${logo(alliance)}<span class="tx"><b>[${escape(alliance.tag)}] ${escape(alliance.name)}</b><small>${mark}</small></span>
                <span class="fig"><b>${short(points)}</b><small>${membersCount(members)}</small></span>`, { value: `alliance:${id}`, style: 'line person g', 'data-key': `alliance-${id}` });
        });

        return `<div class="stack">${rows.join('') || `<p class="nothing">${t('no_alliances')}</p>`}</div>`;
    },
};

function markup() {
    const available = tabs();
    const buttons = available.map(([name, count]) => button('tab', `${t(`alliance_tabs.${name}`)}${count === null ? '' : ` <em>${count}</em>`}`, { value: name, style: 'plate', 'aria-pressed': name === tab ? 'true' : 'false' }));

    return `<div class="room alliance">${head()}${available.length > 1 ? `<div class="tools pages">${buttons.join('')}</div>` : `<h2>${t('alliance_tabs.list')}</h2>`}${sections[tab]()}</div>`;
}

let drawn = null;

export function draw() {
    if (own()) {
        const { team, applications } = own();
        remember([...team, ...applications.map(({ commander }) => commander)]);
    }
    if (!tabs().some(([name]) => name === tab)) [[tab]] = tabs();

    if (drawn === tab) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), 'alliance', markup());
    drawn = tab;
}

/* ---------- dossiers ---------- */

const cancel = () => button('close', t('back'), { style: 'plate' });

/** Form on paper. The button is in the foot, so it names the form it belongs to. */
const paperForm = (name, titleText, fields, submit, { subtitle = '', extra = '' } = {}) => ({
    body: `${heading(titleText, subtitle)}<form id="sc-form" data-form="${name}">${fields}</form>`,
    foot: `<button type="submit" form="sc-form" class="go">${submit}</button>${extra}`,
});

const typed = (name, value) => dossier.input[name] ?? value ?? '';

const question = (titleText, text, order, value = '') => ({
    body: `${heading(titleText)}<p class="t">${text}</p>`,
    foot: `${button(order, titleText, { value, style: 'go red' })}${cancel()}`,
});

const check = (name, label, checked) => `<label class="check"><input type="checkbox" name="${name}" data-input="${name}" ${dossier.input[name] ?? checked ? 'checked' : ''}><span>${label}</span></label>`;

const applicationOf = (id) => own()?.applications.find((application) => application.id === Number(id));

register({
    found: () => paperForm('found', t('found_alliance'), `${field('tag', t('tag'), typed('tag'), { minlength: 3, maxlength: 8, required: true, hint: t('tag_use') })}
        ${field('name', t('name'), typed('name'), { minlength: 3, maxlength: 30, required: true })}`, t('found_alliance')),

    alliance(id) {
        const alliance = state().list.find((entry) => entry.id === Number(id));
        if (!alliance) return null;

        const applied = state().applied.includes(alliance.id);
        const canApply = !own() && alliance.open && !applied && !state().freeAt;
        const facts = `<div class="crest-row">${logo(alliance)}<div>${heading(`[${escape(alliance.tag)}] ${escape(alliance.name)}`)}</div></div>
            ${line(t('ranking'), alliance.rank ? number(alliance.rank) : '–')}${line(t('points'), number(alliance.points))}${line(t('members'), number(alliance.members))}
            ${line(t('points_each'), number(alliance.points / Math.max(1, alliance.members)))}
            ${isAddress(alliance.homepage) ? line(t('homepage'), link(alliance.homepage, escape(new URL(alliance.homepage).hostname), { style: 'txt', target: '_blank', rel: 'noopener noreferrer' })) : ''}
            ${alliance.text ? `<p class="t lines-kept">${escape(alliance.text)}</p>` : ''}`;

        return {
            body: `${facts}${canApply ? `<h2>${t('apply')}</h2>${alliance.applicationText ? `<p class="t lines-kept">${escape(alliance.applicationText)}</p>` : ''}
                <form id="sc-form" data-form="apply">${field('message', t('application_message'), typed('message'), { rows: 4, maxlength: 2000 })}</form>` : ''}`,
            foot: canApply ? `<button type="submit" form="sc-form" class="go">${t('apply')}</button>`
                : own() ? '' : `<p class="${applied ? 'ok' : ''}">${t(applied ? 'applied_use' : state().freeAt ? 'must_wait' : 'not_open')}</p>`,
        };
    },

    member(id) {
        const member = memberOf(id);
        if (!member) return null;

        const canRank = may('manage_ally') && !member.founder;
        const ranks = [{ id: '', name: own().newcomerTitle }, ...own().ranks].map((rank) => button('assign', `<b>${escape(rank.name)}</b>`, {
            value: `${member.id}:${rank.id}`, style: 'option', 'aria-pressed': (member.rankId ?? '') === rank.id ? 'true' : 'false',
        })).join('');

        return {
            body: commanderBody(member, `${line(t('position'), escape(title(member)))}${line(t('joined'), clock(member.joined))}`) + (canRank ? `<h2>${t('give_rank')}</h2><div class="options">${ranks}</div>` : ''),
            foot: isMe(member) ? '' : `${commanderOrders(member)}${may('kick_user') && !member.founder ? button('dossier', t('kick'), { value: `kick:${member.id}`, style: 'plate' }) : ''}`,
        };
    },

    kick: (id) => (memberOf(id) ? question(t('kick'), t('kick_question', { name: escape(memberOf(id).name) }), 'kick', id) : null),

    application(id) {
        const application = applicationOf(id);
        if (!application) return null;

        return {
            body: commanderBody(application.commander, line(t('sent'), clock(application.time))) + (application.message ? `<h2>${t('application_message')}</h2><p class="t lines-kept">${escape(application.message)}</p>` : ''),
            foot: may('edit_applications') ? `${button('accept', t('accept'), { value: id, style: 'go' })}<div class="two">${button('reject', t('reject'), { value: id, style: 'plate' })}
                ${link(`${urls.chat}?playerId=${application.commander.id}`, t('write'), { style: 'plate' })}</div>` : '',
        };
    },

    rank(id) {
        if (!own()) return null;

        const rank = id ? rankOf(id) : { name: '', may: ['see_members'] };
        if (!rank) return null;

        return paperForm('rank', id ? escape(rank.name) : t('new_rank'), `${field('name', t('name'), typed('name', rank.name), { maxlength: 30, required: true })}
            <h2>${t('may')}</h2>${PERMISSIONS.map((permission) => check(permission, t(`permissions.${permission}`), rank.may.includes(permission))).join('')}`,
        t('save_ships'), { extra: id ? button('dossier', t('delete_rank'), { value: `delete-rank:${id}`, style: 'plate' }) : '' });
    },

    'delete-rank': (id) => (own() && rankOf(id) ? question(t('delete_rank'), t('delete_rank_question', { name: escape(rankOf(id).name) }), 'delete-rank', id) : null),

    texts: () => own() && paperForm('texts', t('alliance_tabs.texts'), Object.entries(TEXTS)
        .map(([name, key]) => field(name, t(`${name}_text`), typed(name, own()[key]), { rows: 6, maxlength: 50000, hint: t(`${name}_text_use`) })).join(''), t('save_ships')),

    settings: () => own() && paperForm('settings', t('settings'), `${field('tag', t('tag'), typed('tag', own().tag), { minlength: 3, maxlength: 8, required: true })}
        ${field('name', t('name'), typed('name', own().name), { minlength: 3, maxlength: 30, required: true })}
        ${check('open', t('accepts_applications'), own().open)}
        ${field('homepage', t('homepage'), typed('homepage', own().homepage), { maxlength: 255, placeholder: 'https://' })}
        ${field('logo', t('logo'), typed('logo', own().logo), { maxlength: 255, placeholder: 'https://' })}
        ${field('founder_title', t('founder_title'), typed('founder_title', own().founderTitle), { maxlength: 30, required: true })}
        ${field('newcomer_title', t('newcomer_title'), typed('newcomer_title', own().newcomerTitle), { maxlength: 30, required: true })}`,
    t('save_ships'), { extra: may('delete_ally') ? button('dossier', t('disband'), { value: 'disband', style: 'plate' }) : '' }),

    circular: () => own() && paperForm('circular', t('circular'), `${field('text', t('message'), typed('text'), { rows: 7, maxlength: 2000, required: true })}
        ${own().ranks.length ? `<h2>${t('circular_to')}</h2><p class="t">${t('circular_use')}</p>${own().ranks.map(({ id, name }) => check(`rank-${id}`, escape(name), false)).join('')}` : ''}`, t('send_circular'), { subtitle: t('circular_subtitle') }),

    leave: () => own() && question(t('leave'), t('leave_question', { name: escape(own().name) }), 'leave'),
    disband: () => (may('delete_ally') ? question(t('disband'), t('disband_question', { name: escape(own().name) }), 'disband') : null),
});

/* ---------- what the player does ---------- */

/** Sends an order of the alliance and puts the dossier away. */
const order = (path, data = {}) => send(`${urls.alliance}/${path}`, data, ({ message }) => {
    closeDossier();
    toast(message);
});

export const actions = {
    ...contactActions,
    tab(name) {
        tab = name;
        closeDossier();
        draw();
        showChosen(CHOSEN);
    },
    sort(name) {
        sorting = name;
        draw();
    },
    accept: (id) => order('applications/accept', { application_id: id }),
    reject: (id) => order('applications/reject', { application_id: id }),
    kick: (id) => order('members/kick', { user_id: id }),
    leave: () => order('leave'),
    disband: () => order('disband'),
    'delete-rank': (id) => order('ranks/delete', { rank_id: id }),

    assign(value) {
        const [id, rankId] = value.split(':');
        send(`${urls.alliance}/members/assign-rank`, { user_id: id, rank_id: rankId }, ({ message }) => {
            openDossier('member', id);
            toast(message);
        });
    },
};

const valuesOf = (form) => Object.fromEntries(new FormData(form));

/** Lists travel as numbered fields. */
const asList = (name, values) => Object.fromEntries(values.map((value, index) => [`${name}[${index}]`, value]));

export const forms = {
    found: (form) => order('store', valuesOf(form)),
    apply: (form) => order('apply', { ...valuesOf(form), alliance_id: dossier.value }),
    texts: (form) => order('texts', valuesOf(form)),
    settings: (form) => order('settings', { ...valuesOf(form), open: form.elements.open.checked ? 1 : 0 }),

    rank(form) {
        const values = valuesOf(form);
        const data = { name: values.name, ...asList('permissions', PERMISSIONS.filter((permission) => permission in values)) };
        if (dossier.value) order('ranks/update', { ...data, rank_id: dossier.value });
        else order('ranks/create', data);
    },

    circular(form) {
        const values = valuesOf(form);
        order('circular', { text: values.text, ...asList('ranks', own().ranks.map(({ id }) => id).filter((id) => `rank-${id}` in values)) });
    },
};

export function start() {
    const { visited } = state();
    const wanted = new URLSearchParams(location.search).get('tab');
    if (tabs().some(([name]) => name === wanted)) {
        tab = wanted;
        draw();
        showChosen(CHOSEN);
    }
    if (visited) openDossier('alliance', visited);
    if (visited || wanted) history.replaceState(null, '', urls.alliance);
}
