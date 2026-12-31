/** What the screens about other players share: their bar, the lines of a list and the dossier of a commander. */

import { dossier, openDossier, register } from './dossiers.js';
import { duration, escape, number, short } from './format.js';
import { absenceMark, card, emblem, mug } from './looks.js';
import { send } from './orders.js';
import { now, store, t, urls } from './store.js';
import { button, heading, icon, line, link, picture, toast } from './ui.js';

export const mapUrl = (coordinates) => {
    const [galaxy, system, position] = coordinates.split(':');

    return `${urls.map}?${new URLSearchParams({ galaxy, system, position })}`;
};

/** Bar with the ways to hear from others. */
export function bar(current, content = '') {
    const { counts } = store.state;
    const tab = (name, url, label, count) => link(url, `${label}${count ? ` <em>${count}</em>` : ''}`, { style: 'plate', 'aria-current': name === current ? 'page' : null });

    return `<div class="bar" style="--im:url(${picture('headers/movement')})">
        <div class="seg">${tab('reports', urls.reports, t('reports'), counts.messages)}${tab('chat', urls.chat, t('chat.title'), counts.chat)}${tab('comrades', urls.buddies, t('comrades'), counts.buddies)}</div>${content}</div>`;
}

/* ---------- commanders ---------- */

/** Everybody seen on this page, so that a dossier can be opened from any list. */
const known = new Map();

export const remember = (commanders) => commanders.forEach((commander) => known.set(commander.id, { ...known.get(commander.id), ...commander }));

export const presence = ({ online, seen, absence }) => {
    if (absence === 'vacation') return t('absence.vacation');
    if (online) return t('online');
    if (online === null || !seen) return absence ? t(`absence.${absence}`) : '';

    return t('seen_ago', { time: duration(now() - seen).split(' ')[0] });
};

/** Brings the chosen one of a row of buttons into view, as phones have no room for all. */
export const showChosen = (selector) => document.querySelector(selector)?.scrollIntoView({ inline: 'center', block: 'nearest' });

export const membersCount = (count) => (count === 1 ? t('one_member') : t('members_count', { count }));

export const face = ({ look, online }) => mug(look, { style: `face ${online ? 'here' : ''}` });

export const allianceTag = ({ alliance }) => (alliance ? ` <span class="tagged">[${escape(alliance.tag)}]</span>` : '');

/** Line with the figures of a commander. */
export function commanderRow(commander, { subtitle = null, end = '', dossierName = 'commander' } = {}) {
    const { id, name, look, rank, points, home } = commander;
    const text = subtitle ?? ([presence(commander), home].filter(Boolean).join(' · ') || t('no_base'));

    return `<div class="line person" data-key="person-${id}">
        ${button('dossier', `${face(commander)}<span class="tx"><b>${escape(name)}${absenceMark(commander.absence)}${emblem(look)}${allianceTag(commander)}</b><small>${text}</small></span>
            <span class="fig"><b>${short(points)}</b><small>${rank ? t('rank', { rank: number(rank) }) : t('points')}</small></span>`, { value: `${dossierName}:${id}`, style: 'g' })}
        ${end ? `<span class="end">${end}</span>` : ''}</div>`;
}

export function commanderBody(commander, extra = '') {
    const { name, look, points, rank, alliance, home, simulated } = commander;

    return `${card(look, name, presence(commander))}${extra}${simulated ? `<p class="t">${t('simulated_use')}</p>` : ''}
        ${line(t('ranking'), rank ? number(rank) : '–')}${line(t('points'), number(points))}
        ${line(t('alliance'), alliance ? link(`${urls.alliance}?alliance_id=${alliance.id}`, `[${escape(alliance.tag)}]`, { style: 'txt' }) : '–')}
        ${line(t('first_base'), home ? link(mapUrl(home), home, { style: 'txt' }) : '–')}`;
}

/** Orders about somebody else. */
export function commanderOrders({ id, relation, reachable = true }) {
    if (!reachable) return '';

    const order = (name, symbol, label) => button(name, `${icon(symbol)}${label}`, { value: id, style: 'plate' });

    return `${link(`${urls.chat}?playerId=${id}`, `${icon('message')}${t('write')}`, { style: 'go' })}<div class="two">
        ${relation === 'comrade' ? order('dossier-remove', 'x', t('remove_comrade')) : relation === 'waiting' ? '' : order('comrade', 'user', t('ask_comrade'))}
        ${relation === 'ignored' ? order('unignore', 'eye', t('stop_ignoring')) : order('ignore', 'x', t('ignore'))}</div>`;
}

register({
    commander(id) {
        const commander = known.get(Number(id));

        return commander && { body: commanderBody(commander), foot: commander.id === store.state.player.id ? '' : commanderOrders(commander) };
    },

    'remove-comrade'(id) {
        const { name } = known.get(Number(id));

        return {
            body: `${heading(t('remove_comrade'))}<p class="t">${t('remove_comrade_question', { name: escape(name) })}</p>`,
            foot: `${button('remove-comrade', t('remove_comrade'), { value: id, style: 'go red' })}${button('dossier', t('back'), { value: `commander:${id}`, style: 'plate' })}`,
        };
    },
});

const change = (id, relation) => remember([{ id: Number(id), relation }]);

/** Shows the commander again as they are now, if that is what the player was looking at. */
const showAgain = (id, message) => {
    if (dossier.name) openDossier('commander', id);
    toast(message);
};

export const actions = {
    'dossier-remove': (id) => openDossier('remove-comrade', id),
    comrade: (id) => send(urls.inviteComrade, { receiver_id: id }, () => {
        change(id, 'waiting');
        showAgain(id, t('request_sent'));
    }),
    'remove-comrade': (id) => send(`${urls.buddies}/${id}/remove`, {}, () => {
        change(id, 'other');
        showAgain(id, t('comrade_removed'));
    }),
    ignore: (id) => send(urls.ignore, { ignored_user_id: id }, () => {
        change(id, 'ignored');
        showAgain(id, t('ignored_now'));
    }),
    unignore: (id) => send(urls.unignore, { ignored_user_id: id }, () => {
        change(id, 'other');
        showAgain(id, t('ignored_no_more'));
    }),
};

