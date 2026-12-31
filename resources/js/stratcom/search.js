/** Looks for players, bases and alliances by a part of their names. */

import { ask } from './api.js';
import { actions as contactActions, commanderRow, face, mapUrl, membersCount, remember } from './contacts.js';
import { escape, number, short } from './format.js';
import { absenceMark } from './looks.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, icon, link, picture, toast } from './ui.js';

const PLACES = ['players', 'bases', 'alliances'];

const asked = new URLSearchParams(location.search);

let place = PLACES.includes(asked.get('in')) ? asked.get('in') : 'players';
let text = asked.get('text') ?? '';

/** What was found, or null before looking. */
let found = null;

const rows = {
    players: (commander) => commanderRow(commander),

    bases: ({ id, name, coordinates, commander }) => `<div class="line person" data-key="base-${id}">
        ${button('dossier', `${face(commander)}<span class="tx"><b>${escape(name)}</b><small>${escape(commander.name)}${absenceMark(commander.absence)}</small></span>`, { value: `commander:${commander.id}`, style: 'g' })}
        <span class="end">${link(mapUrl(coordinates), `${icon('map-pin')}${coordinates}`, { style: 'plate' })}</span></div>`,

    alliances: ({ id, tag, name, members, points, rank }) => `<div class="line person" data-key="alliance-${id}">
        ${link(`${urls.alliance}?alliance_id=${id}`, `<i class="face" aria-hidden="true">${escape([...tag][0] ?? '?')}</i><span class="tx"><b>[${escape(tag)}] ${escape(name)}</b><small>${membersCount(members)}</small></span>
            <span class="fig"><b>${short(points)}</b><small>${rank ? t('rank', { rank: number(rank) }) : t('points')}</small></span>`, { style: 'g' })}</div>`,
};

function markup() {
    const results = found === null ? `<p class="nothing">${t('search_use')}</p>`
        : found.length ? `<h2>${t('found_count', { count: number(found.length) })}</h2>${found.map(rows[place]).join('')}` : `<p class="nothing">${t('nothing_found')}</p>`;

    return `<div class="desk ranks search"><div class="bar" style="--im:url(${picture('headers/overview-normal')})">
            <form class="find" data-form="search"><input type="text" name="text" value="${escape(text)}" minlength="2" maxlength="30" placeholder="${t('search_field')}" aria-label="${t('search_field')}" required>
                <button class="plate sq" aria-label="${t('search')}">${icon('search')}</button></form>
            <div class="seg">${PLACES.map((name) => button('in', t(`search_in.${name}`), { value: name, style: 'plate', 'aria-pressed': name === place ? 'true' : 'false' })).join('')}</div></div>
        <div class="lines">${results}</div></div>`;
}

let drawn = false;

export function draw() {
    if (found && place !== 'alliances') remember(place === 'bases' ? found.map(({ commander }) => commander) : found);

    if (drawn) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), 'search', markup());
    drawn = true;
}

async function look() {
    try {
        found = (await ask(urls.searchFor, { text, in: place }, { method: 'GET' })).found;
        // The way back from what was found leads to the same results.
        history.replaceState(null, '', `${location.pathname}?${new URLSearchParams({ text, in: place })}`);
        draw();
    } catch (error) {
        toast(error.message);
    }
}

export const actions = {
    ...contactActions,
    in(name) {
        place = name;
        found = null;
        text = $('.search input').value.trim();
        draw();
        if (text.length > 1) look();
    },
};

export const forms = {
    search(form) {
        text = form.elements.text.value.trim();
        if (text.length > 1) look();
    },
};

export function start() {
    if (text.length > 1) look();
    else if (matchMedia('(pointer: fine)').matches) $('.search input').focus();
}
