/** The comrades: who they are, requests in both directions and players that are ignored. */

import { ask } from './api.js';
import { actions as contactActions, bar, commanderRow, remember } from './contacts.js';
import { clock, escape } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, icon, link, toast } from './ui.js';

/** Players with the name that was looked for, or null before looking. */
let found = null;

function rememberAll() {
    const { list, received, sent, ignored } = store.state.comrades;
    const as = (relation, commanders) => remember(commanders.map((commander) => ({ ...commander, relation })));

    as('other', found ?? []);
    as('waiting', [...received, ...sent].map(({ commander }) => commander));
    as('ignored', ignored);
    as('comrade', list);
}

const section = (title, rows) => (rows.length ? `<h2>${title} <small>${rows.length}</small></h2>${rows.join('')}` : '');

const requestText = ({ message, time }) => (message ? `“${escape(message)}”` : clock(time));

const writeTo = ({ id }) => link(`${urls.chat}?playerId=${id}`, icon('message'), { style: 'plate sq', 'aria-label': t('write') });

function markup() {
    const { list, received, sent, ignored } = store.state.comrades;
    const order = (name, id, content, style = 'plate') => button(name, content, { value: id, style });

    const results = found && (found.length
        ? section(t('found'), found.map((commander) => commanderRow(commander)))
        : `<p class="nothing">${t('nobody_found')}</p>`);

    return `<div class="desk">${bar('comrades')}
        <div class="side"><form class="find" data-form="find"><input type="text" name="name" minlength="2" maxlength="30" placeholder="${t('find_player')}" aria-label="${t('find_player')}" required>
            <button class="plate sq" aria-label="${t('search')}">${icon('search')}</button></form>${results ?? `<p class="nothing hint">${t('find_use')}</p>`}</div>
        <div class="lines">
            ${section(t('requests_received'), received.map((request) => commanderRow(request.commander, {
        subtitle: requestText(request),
        end: order('accept', request.id, t('accept'), 'go') + order('reject', request.id, icon('x'), 'plate sq'),
    })))}
            ${section(t('comrades'), list.map((commander) => commanderRow(commander, { end: writeTo(commander) }))) || `<h2>${t('comrades')}</h2><p class="nothing">${t('no_comrades_yet')}</p>`}
            ${section(t('requests_sent'), sent.map((request) => commanderRow(request.commander, { subtitle: requestText(request), end: order('withdraw', request.id, t('withdraw')) })))}
            ${section(t('ignored_players'), ignored.map((commander) => commanderRow(commander, { end: order('unignore', commander.id, t('stop_ignoring')) })))}
        </div></div>`;
}

let drawn = false;

export function draw() {
    rememberAll();
    if (drawn) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), 'comrades', markup());
    drawn = true;
}

const answer = (verb, message) => (id) => send(`${urls.buddies}/requests/${id}/${verb}`, {}, () => toast(t(message)));

export const actions = {
    ...contactActions,
    accept: answer('accept', 'request_accepted'),
    reject: answer('reject', 'request_rejected'),
    withdraw: answer('cancel', 'request_withdrawn'),
};

export const forms = {
    async find(form) {
        try {
            found = (await ask(urls.findPlayers, { name: form.elements.name.value }, { method: 'GET' })).players;
            draw();
        } catch (error) {
            toast(error.message);
        }
    },
};

