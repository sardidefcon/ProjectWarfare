/** The ranking of players and alliances, by points of each kind. */

import { query, refresh } from './api.js';
import { actions as contactActions, commanderBody, commanderOrders, face, membersCount, remember } from './contacts.js';
import { closeDossier, register } from './dossiers.js';
import { escape, number, short } from './format.js';
import { absenceMark, emblem, titleOf } from './looks.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, heading, icon, line, link, picture, toast } from './ui.js';

const KINDS = ['general', 'economy', 'research', 'military'];
const CATEGORIES = { players: 1, alliances: 2 };

const ranking = () => store.state.ranking;
const isOfPlayers = () => ranking().of === 'players';
const alliance = (id) => ranking().list.find((entry) => entry.id === Number(id));

/** Medal of the first three, number of the rest. */
const place = ({ position }) => `<span class="nr ${position <= 3 ? `medal m${position}` : ''}">${number(position)}</span>`;

const cell = (style, content) => `<span class="${style}">${content}</span>`;

function row(entry) {
    const { ownId, sought, kind } = ranking();
    const { id, name, score } = entry;
    const style = `tr ${id === ownId ? 'own' : ''} ${id === sought ? 'sought' : ''}`;
    const options = { style, 'data-key': `${ranking().of}-${id}` };

    if (!isOfPlayers()) {
        const { tag, members, average } = entry;

        return button('dossier', `${place(entry)}<b class="name">[${escape(tag)}] ${escape(name)}</b>${cell('title', membersCount(members))}${cell('home average', short(average))}<b class="points">${short(score)}</b>`, { value: `ranked-alliance:${id}`, ...options });
    }

    const { alliance: group, home, ships, relation } = entry;
    const marks = [group && `[${escape(group.tag)}]`, relation === 'comrade' && t('comrade')].filter(Boolean).join(' · ');

    return button('dossier', `${place(entry)}<b class="name">${face(entry)}<span>${escape(name)}${absenceMark(entry.absence)}${emblem(entry.look)}${entry.look.title ? `<small>${titleOf(entry.look)}</small>` : ''}</span></b>${cell('title', marks || '–')}
        ${cell('home', kind === 'military' ? `${icon('ship')} ${number(ships ?? 0)}` : home ?? '–')}<b class="points">${short(score)}</b>`, { value: `ranked:${id}`, ...options });
}

function table() {
    const { list, kind } = ranking();
    if (!list.length) return `<p class="nothing">${t(isOfPlayers() ? 'nobody_ranked' : 'no_alliances')}</p>`;

    const titles = isOfPlayers() ? ['name', 'alliance', kind === 'military' ? 'ships' : 'first_base'] : ['name', 'members', 'points_each'];

    return `<div class="members ranked"><div class="tr th"><span class="nr">#</span>${['name', 'title', 'home'].map((style, index) => cell(style, t(titles[index]))).join('')}${cell('points', t('points'))}</div>
        ${list.map(row).join('')}</div>`;
}

function pager() {
    const { page, pages, total, ownRank } = ranking();
    const turn = (step, symbol, label) => button('turn', icon(symbol), { value: page + step, style: 'plate sq', 'aria-label': t(label), disabled: page + step < 1 || page + step > pages });

    return `<p>${t(isOfPlayers() ? 'players_count' : 'alliances_count', { count: number(total) })}</p>
        ${ownRank ? button('find-own', `${icon('user')}${t('own_place', { rank: number(ownRank) })}`, { style: 'plate' }) : ''}
        ${pages > 1 ? `${turn(-1, 'chevron-left', 'previous_page')}<span>${page} / ${pages}</span>${turn(1, 'chevron-right', 'next_page')}` : ''}`;
}

function markup() {
    const { of, kind } = ranking();
    const choice = (action, name, label, isChosen) => button(action, label, { value: name, style: 'plate', 'aria-pressed': isChosen ? 'true' : 'false' });

    return `<div class="desk ranks"><div class="bar" style="--im:url(${picture('headers/overview-normal')})">
            <div class="seg">${Object.keys(CATEGORIES).map((name) => choice('of', name, t(`rank_of.${name}`), name === of)).join('')}</div>
            <div class="seg">${KINDS.map((name) => choice('kind', name, t(`rank_kinds.${name}`), name === kind)).join('')}</div></div>
        <div class="lines"><div class="head">${pager()}</div>${table()}</div></div>`;
}

let drawn = null;

export function draw() {
    const { of, kind, page, list } = ranking();
    const key = [of, kind, page].join();
    if (isOfPlayers()) remember(list);

    if (drawn === key) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), key, markup());
    drawn = key;
}

/* ---------- dossiers ---------- */

const scoreLine = ({ score, position }) => `${line(t(`rank_kinds.${ranking().kind}`), number(score))}${line(t('place'), number(position))}`;

register({
    ranked(id) {
        const entry = alliance(id);
        if (!entry || !isOfPlayers()) return null;

        const isGeneral = ranking().kind === 'general';

        return {
            body: commanderBody(entry, isGeneral ? '' : scoreLine(entry)) + (entry.ships === null ? '' : line(t('ships'), number(entry.ships))),
            foot: entry.id === store.state.player.id ? '' : commanderOrders(entry),
        };
    },

    'ranked-alliance'(id) {
        const entry = alliance(id);
        if (!entry || isOfPlayers()) return null;

        return {
            body: `${heading(`[${escape(entry.tag)}] ${escape(entry.name)}`)}${scoreLine(entry)}${line(t('members'), number(entry.members))}${line(t('points_each'), number(entry.average))}`,
            foot: link(`${urls.alliance}?alliance_id=${entry.id}`, `${icon('users')}${t('see_alliance')}`, { style: 'go' }),
        };
    },
});

/* ---------- what the player does ---------- */

const showOwn = () => $('.tr.sought, .tr.own')?.scrollIntoView({ block: 'center' });

async function look({ of = ranking().of, kind = ranking().kind, page = 0, showsOwn = false }) {
    Object.assign(query, { category: CATEGORIES[of], type: KINDS.indexOf(kind), p: page, searchRelId: null });
    closeDossier();
    try {
        await refresh();
        const { category, type, p } = query;
        query.p = ranking().page;
        history.replaceState(null, '', `${urls.ranking}?${new URLSearchParams({ category, type, ...(p ? { page: p } : {}) })}`);
        if (showsOwn) showOwn();
    } catch {
        toast(t('offline'));
    }
}

export const actions = {
    ...contactActions,
    of: (of) => look({ of, showsOwn: true }),
    kind: (kind) => look({ kind, showsOwn: true }),
    turn: (page) => look({ page: Number(page) }),
    'find-own': () => look({ showsOwn: true }),
};

export function start() {
    const { of, type, page } = ranking();
    Object.assign(query, { category: CATEGORIES[of], type, p: page });
    showOwn();
}
