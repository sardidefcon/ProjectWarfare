/** The account of the player: name, portrait, password, recon and vacation. */

import { portraits } from './commander.js';
import { closeDossier, register } from './dossiers.js';
import { duration, escape, number } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { now, store, t, urls } from './store.js';
import { $, button, heading, icon, line, picture, toast } from './ui.js';

const account = () => store.state.account;

let open = 'name';

/** Portrait that the player is looking at, before using it. */
let portrait = null;

const input = (name, label, { type = 'text', hint = '', value = '', ...rest } = {}) => `<label class="field"><span>${label}</span>
    <input type="${type}" name="${name}" value="${escape(value)}" ${Object.entries(rest).map(([key, content]) => (content === true ? key : `${key}="${content}"`)).join(' ')}>${hint ? `<small>${hint}</small>` : ''}</label>`;

const secret = (name, label, autocomplete, rest = {}) => input(name, label, { type: 'password', autocomplete, required: true, maxlength: 128, ...rest });

const submit = (label, note = '', disabled = false) => `<p class="ok">${note}</p><button type="submit" form="sc-account" class="go" ${disabled ? 'disabled' : ''}>${label}</button>`;

const form = (name, fields) => `<form id="sc-account" data-form="${name}">${fields}</form>`;

const recon = () => (account().drones ? t('recon_drones', { count: number(account().drones) }) : t('recon_default'));

/** What can be changed: what the list says about it, its page and the order below. */
const PARTS = {
    name: {
        symbol: 'user',
        now: () => escape(account().name),
        page: () => (account().nameFrom
            ? `<h2>${t('commander_name')}</h2>${line(t('commander_name'), escape(account().name))}<p class="t">${t('name_use')}</p>`
            : `<h2>${t('commander_name')}</h2><p class="t">${t('name_use')}</p>
                ${form('change-name', input('name', t('new_name'), { hint: t('name_hint'), required: true, minlength: 3, maxlength: 20, autocomplete: 'off' }) + secret('password', t('current_password'), 'current-password'))}`),
        order: () => (account().nameFrom ? submit(t('change_name'), t('name_wait', { time: duration(account().nameFrom - now()) }), true) : submit(t('change_name'))),
    },
    portrait: {
        image: () => picture(`avatars/${store.state.player.avatar}`),
        now: () => t(`commander.avatars.${store.state.player.avatar}`),
        page: () => `<h2>${t('commander.portrait')}</h2><p class="t">${t('commander.portrait_use')}</p>${portraits(account().avatars, portrait ?? store.state.player.avatar)}`,
        order: () => `<p class="ok"></p>${button('use-portrait', t('commander.change_portrait'), { style: 'go', disabled: (portrait ?? store.state.player.avatar) === store.state.player.avatar })}`,
    },
    password: {
        symbol: 'shield',
        now: () => '••••••••',
        page: () => `<h2>${t('password')}</h2>${line(t('email'), escape(account().email))}
            ${form('change-password', secret('current', t('current_password'), 'current-password')
                + secret('password', t('new_password'), 'new-password', { minlength: 8, hint: t('password_use') })
                + secret('repeated', t('repeat_password'), 'new-password', { minlength: 8 }))}`,
        order: () => submit(t('change_password')),
    },
    recon: {
        symbol: 'eye',
        now: recon,
        page: () => `<h2>${t('recon_title')}</h2><p class="t">${t('recon_use')}</p>
            ${form('drones', input('amount', t('recon_amount'), { type: 'number', inputmode: 'numeric', min: 1, max: 1000000, placeholder: 1, value: account().drones ?? '', hint: t('recon_hint') }))}`,
        order: () => submit(t('save')),
    },
    vacation: {
        symbol: 'anchor',
        now: () => t(account().vacation.active ? 'vacation_on' : 'vacation_off'),
        page: () => `<h2>${t('vacation')}</h2><p class="t">${t('vacation_use')}</p><p class="t">${t('vacation_rules')}</p>`,
        order() {
            const { active, until, canStart, canEnd } = account().vacation;
            if (active) {
                return `<p class="ok">${canEnd || !until ? '' : t('vacation_until', { time: duration(until - now()) })}</p>${button('end-vacation', t('vacation_end'), { style: 'go', disabled: !canEnd })}`;
            }

            return `<p class="${canStart ? 'ok' : ''}">${canStart ? '' : t('vacation_fleets')}</p>${button('dossier', t('vacation_start'), { value: 'vacation', style: 'go', disabled: !canStart })}`;
        },
    },
};

const title = (name) => t({ name: 'commander_name', portrait: 'commander.portrait', recon: 'recon_title' }[name] ?? name);

function markup() {
    const rows = Object.entries(PARTS).map(([name, part]) => button('open', `${part.image ? `<img src="${part.image()}" alt="">` : icon(part.symbol)}<span class="tx"><b>${title(name)}</b><small>${part.now()}</small></span>`, {
        value: name, style: 'seller entry', 'aria-pressed': name === open ? 'true' : 'false', 'data-key': `part-${name}`,
    })).join('');

    return `<div class="fleet trade account"><div class="bar" style="--im:url(${picture('headers/officers')})"><h1>${t('settings')}</h1><p>${t('settings_use')}</p></div>
        <div class="yard"><div class="sellers">${rows}</div></div>
        <section class="paper" aria-label="${title(open)}"><div class="doc one" data-key="page-${open}"><div>${PARTS[open].page()}</div></div><div class="sign" data-key="sign-${open}">${PARTS[open].order()}</div></section></div>`;
}

let drawn = null;

/** While somebody fills in a form, news from the server must not empty it. */
export function draw(isNew = false) {
    const root = $('#sc-base');
    const isTyping = !isNew && [...root.querySelectorAll('#sc-account input')].some((field) => field.value !== field.defaultValue);
    if (isTyping) return;

    if (drawn && !isNew) patch(root, markup());
    else drawScreen(root, 'account', markup());
    drawn = true;
}

const valuesOf = (form_) => Object.fromEntries(new FormData(form_));

const change = (url, data, message) => send(url, data, () => {
    draw(true);
    toast(t(message));
});

export const forms = {
    'change-name': (form_) => change(urls.changeName, valuesOf(form_), 'name_changed'),
    'change-password': (form_) => change(urls.changePassword, valuesOf(form_), 'password_changed'),
    drones: (form_) => change(urls.setDrones, valuesOf(form_), 'saved'),
};

const setVacation = (active, message) => send(urls.setVacation, { active }, () => {
    closeDossier();
    draw(true);
    toast(t(message));
});

export const actions = {
    open(name) {
        open = name;
        draw(true);
    },
    portrait(name) {
        portrait = name;
        draw();
    },
    'use-portrait': () => change(urls.changeAvatar, { avatar: portrait }, 'commander.portrait_changed'),
    'start-vacation': () => setVacation(1, 'vacation_started'),
    'end-vacation': () => setVacation(0, 'vacation_ended'),
};

register({
    vacation: () => ({
        body: `${heading(t('vacation_question'))}<p class="t">${t('vacation_use')}</p><p class="t">${t('vacation_rules')}</p>`,
        foot: `${button('start-vacation', t('vacation_start'), { style: 'go red' })}${button('close', t('back'), { style: 'plate' })}`,
    }),
});
