/** What the player should know about this server: how it is set up, its rules and the legal notice. */

import { escape, number } from './format.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, line, picture } from './ui.js';

const TABS = ['about', 'rules', 'legal'];

let screen = $('#sc-base')?.dataset.screen;

const shown = (value) => (typeof value === 'boolean' ? t(value ? 'yes' : 'no') : typeof value === 'number' ? number(value) : value);

const about = () => Object.entries(store.state.server.sections).map(([section, values]) => `<div><h2>${t(`server_sections.${section}`)}</h2>
    ${Object.entries(values).map(([name, value]) => line(t(`server_values.${name}`), shown(value))).join('')}</div>`).join('');

/** Rules and legal notice are written by whoever runs the server, and the server cleans them. */
const text = () => `<div class="prose">${store.state.server[screen] || `<p>${t('server_empty')}</p>`}</div>`;

function markup() {
    return `<div class="desk ranks server"><div class="bar" style="--im:url(${picture('headers/movement')})">
            <div class="seg">${TABS.map((name) => button('tab', t(`server_tabs.${name}`), { value: name, style: 'plate', 'aria-pressed': name === screen ? 'true' : 'false' })).join('')}</div><p>${escape(store.state.server.name)}</p></div>
        <div class="lines"><section class="leaf ${screen}">${screen === 'about' ? about() : text()}</section></div></div>`;
}

let drawn = null;

export function draw() {
    if (drawn === screen) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), screen, markup());
    drawn = screen;
}

export const actions = {
    tab(name) {
        screen = name;
        history.replaceState(null, '', name === 'about' ? urls.server : `${urls.server}?show=${name}`);
        draw();
    },
};
